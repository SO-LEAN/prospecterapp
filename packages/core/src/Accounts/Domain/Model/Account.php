<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

use Prospecter\Core\Accounts\Domain\Event\AccountIdentityRevised;
use Prospecter\Core\Accounts\Domain\Event\AccountLogoChanged;
use Prospecter\Core\Accounts\Domain\Event\AccountLogoRemoved;
use Prospecter\Core\Accounts\Domain\Event\AccountOpened;
use Prospecter\Core\Accounts\Domain\Event\AccountRelocated;
use Prospecter\Core\Accounts\Domain\Event\TwoFactorNoLongerRequired;
use Prospecter\Core\Accounts\Domain\Event\TwoFactorRequired;
use Prospecter\Core\Accounts\Domain\Exception\AccountWithoutCorporateName;
use Prospecter\Core\Accounts\Domain\Exception\AdministratorsOnly;
use Prospecter\Core\Accounts\Domain\Exception\NoLogoToRemove;
use Prospecter\Core\Accounts\Domain\Exception\UnknownAccount;
use Prospecter\Core\Accounts\Domain\Rule\AccountPossibilities;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Event\RecordsEvents;
use Prospecter\Core\SharedKernel\Domain\Event\ReleasesEvents;
use Prospecter\Core\SharedKernel\Domain\File\File;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Location\GeoPoint;

/**
 * Aggregate root: an organization that uses Prospecter. Its members manage it.
 */
final class Account implements ReleasesEvents
{
    use RecordsEvents;

    private ?File $logo = null;
    private ?Address $address = null;
    private ?GeoPoint $geoPoint = null;
    private bool $twoFactorRequired = false;
    private \DateTimeImmutable $modifiedAt;

    private function __construct(
        private readonly AccountId $id,
        private LegalIdentity $legalIdentity,
        private readonly ContactDetails $contactDetails,
        private readonly \DateTimeImmutable $createdAt,
    ) {
        $this->modifiedAt = $createdAt;
    }

    public static function open(AccountId $id, LegalIdentity $legalIdentity, \DateTimeImmutable $at, ContactDetails $contactDetails = new ContactDetails()): self
    {
        return new self($id, $legalIdentity, $contactDetails, $at);
    }

    /**
     * An organization opens its account with its founder. The founder becomes its first member under the given
     * profile. The gesture names the new account and its founder.
     *
     * @throws AccountWithoutCorporateName
     */
    public static function openBy(Gesture $gesture, ProfileId $founderProfile, LegalIdentity $legalIdentity): self
    {
        if (!$legalIdentity->hasCorporateName()) {
            throw AccountWithoutCorporateName::because('An account needs its organization\'s corporate name', 'corporateName');
        }

        $account = new self($gesture->accountId, $legalIdentity, new ContactDetails(), $gesture->at);
        $account->recordThat(new AccountOpened($gesture->accountId, $gesture->by, $founderProfile, $gesture->at));

        return $account;
    }

    public function id(): AccountId
    {
        return $this->id;
    }

    public function reviseLegalIdentity(LegalIdentity $legalIdentity, Member $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(AccountIntent::ReviseLegalIdentity, $by);
        $this->legalIdentity = $legalIdentity;
        $this->modifiedAt = $at;
        $this->recordThat(new AccountIdentityRevised($this->id, $by->id(), $at));
    }

    public function changeLogo(File $logo, Member $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(AccountIntent::ChangeLogo, $by);
        $this->logo = $logo;
        $this->modifiedAt = $at;
        $this->recordThat(new AccountLogoChanged($this->id, $by->id(), $at));
    }

    /**
     * @throws NoLogoToRemove
     */
    public function removeLogo(Member $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(AccountIntent::RemoveLogo, $by);
        $removed = $this->logo ?? throw new \LogicException(sprintf('The account %s has no logo to remove', $this->id));
        $this->logo = null;
        $this->modifiedAt = $at;
        $this->recordThat(new AccountLogoRemoved($this->id, $by->id(), $removed->url, $at));
    }

    /**
     * Sets where the account's organization is. The routes to the organizations it prospects start there. An address
     * without any part erases it.
     */
    public function relocateTo(Address $address, ?GeoPoint $geoPoint, Member $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(AccountIntent::Relocate, $by);
        $this->address = $address->isEmpty() ? null : $address;
        $this->geoPoint = $geoPoint;
        $this->modifiedAt = $at;
        $this->recordThat(new AccountRelocated($this->id, $by->id(), $at));
    }

    /**
     * Every member of the account signs in with a second factor.
     */
    public function requireTwoFactor(Member $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(AccountIntent::RequireTwoFactor, $by);
        $this->twoFactorRequired = true;
        $this->modifiedAt = $at;
        $this->recordThat(new TwoFactorRequired($this->id, $by->id(), $at));
    }

    /**
     * Every member of the account may sign in with their password alone again.
     */
    public function stopRequiringTwoFactor(Member $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(AccountIntent::StopRequiringTwoFactor, $by);
        $this->twoFactorRequired = false;
        $this->modifiedAt = $at;
        $this->recordThat(new TwoFactorNoLongerRequired($this->id, $by->id(), $at));
    }

    /**
     * An account is unknown to anyone who does not belong to it. Only its administrators change or remove its logo, and
     * require a second factor or stop requiring it.
     * Its members are refused what its state does not offer.
     *
     * @throws UnknownAccount
     * @throws AdministratorsOnly
     * @throws NoLogoToRemove
     */
    private function ensurePossible(AccountIntent $intent, Member $by): void
    {
        if (!$this->id->equals($by->accountId())) {
            throw UnknownAccount::identifiedBy($this->id);
        }

        if (!$this->offers($intent, $by->administers(), true)) {
            throw $this->administratorsOnly($intent);
        }

        if (!$this->offers($intent, $by->administers(), null !== $this->logo)) {
            throw NoLogoToRemove::because('There is no logo to remove', 'logo');
        }
    }

    private function offers(AccountIntent $intent, bool $toAnAdministrator, bool $withALogo): bool
    {
        return in_array($intent, AccountPossibilities::given(true, $toAnAdministrator, $withALogo), true);
    }

    private function administratorsOnly(AccountIntent $intent): AdministratorsOnly
    {
        return AdministratorsOnly::because(match ($intent) {
            AccountIntent::ChangeLogo => 'Only the account\'s administrators can change its logo',
            AccountIntent::RemoveLogo => 'Only the account\'s administrators can remove its logo',
            AccountIntent::RequireTwoFactor => 'Only the account\'s administrators can require two-factor authentication',
            AccountIntent::StopRequiringTwoFactor => 'Only the account\'s administrators can stop requiring two-factor authentication',
            default => throw new \LogicException(sprintf('%s is open to every member', $intent->name)),
        });
    }
}
