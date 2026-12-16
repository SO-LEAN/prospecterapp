<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

use Prospecter\Core\Accounts\Domain\Event\OrganizationSignedUp;
use Prospecter\Core\Accounts\Domain\Event\OrganizationSignedUpAgain;
use Prospecter\Core\Accounts\Domain\Event\SignUpAccepted;
use Prospecter\Core\Accounts\Domain\Event\SignUpAttached;
use Prospecter\Core\Accounts\Domain\Event\SignUpConfirmed;
use Prospecter\Core\Accounts\Domain\Event\SignUpFrozen;
use Prospecter\Core\Accounts\Domain\Event\SignUpRefused;
use Prospecter\Core\Accounts\Domain\Exception\MemberWithoutRole;
use Prospecter\Core\Accounts\Domain\Exception\SignUpIntentNotOffered;
use Prospecter\Core\Accounts\Domain\Exception\SignUpWithoutCorporateName;
use Prospecter\Core\Accounts\Domain\Rule\SignUpPossibilities;
use Prospecter\Core\Accounts\Domain\Rule\WorkingRole;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Event\RecordsEvents;
use Prospecter\Core\SharedKernel\Domain\Event\ReleasesEvents;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Aggregate root: an organization that signed up alone, before any account is open for it. The email the person
 * signs in with belongs to authentication, outside the core.
 */
final class SignUp implements ReleasesEvents
{
    use RecordsEvents;

    private \DateTimeImmutable $modifiedAt;

    /** how many times the person signed their organization up under this sign-up */
    private int $attempts = 1;

    private function __construct(
        private readonly SignUpId $id,
        private readonly AccountId $accountId,
        private LegalIdentity $legalIdentity,
        private SignUpStatus $status,
        private readonly \DateTimeImmutable $createdAt,
    ) {
        $this->modifiedAt = $createdAt;
    }

    /**
     * A person signs their organization up. The sign-up waits for the confirmation of their email. Once accepted, it
     * opens the account under the given id.
     *
     * @throws SignUpWithoutCorporateName
     */
    public static function start(SignUpId $id, AccountId $accountId, LegalIdentity $legalIdentity, \DateTimeImmutable $at): self
    {
        self::ensureCorporateName($legalIdentity);
        $signUp = new self($id, $accountId, $legalIdentity, SignUpStatus::AwaitingConfirmation, $at);
        $signUp->recordThat(new OrganizationSignedUp($accountId, $id, $at));

        return $signUp;
    }

    public function id(): SignUpId
    {
        return $this->id;
    }

    /**
     * The list the sign-up stands in: a frozen sign-up still awaits its validation.
     */
    public function listedIn(): SignUpList
    {
        return match ($this->status) {
            SignUpStatus::AwaitingConfirmation => SignUpList::ToConfirm,
            SignUpStatus::AwaitingValidation, SignUpStatus::Frozen => SignUpList::ToValidate,
            SignUpStatus::Refused => SignUpList::Refused,
            SignUpStatus::Accepted => SignUpList::Accepted,
        };
    }

    /**
     * The person confirmed their email: the sign-up waits for its validation. A sign-up confirmed already stays as it
     * is.
     */
    public function confirm(\DateTimeImmutable $at): void
    {
        if (SignUpStatus::AwaitingConfirmation !== $this->status) {
            return;
        }

        $this->status = SignUpStatus::AwaitingValidation;
        $this->modifiedAt = $at;
        $this->recordThat(new SignUpConfirmed($this->accountId, $this->id, $at));
    }

    /**
     * A super administrator accepts the sign-up: its account opens, and the person who signed up founds it with the
     * given empty profile.
     */
    public function accept(ProfileId $founderProfile, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(SignUpIntent::Accept);
        $this->status = SignUpStatus::Accepted;
        $this->modifiedAt = $at;
        $this->recordThat(new SignUpAccepted($this->accountId, $this->id, $founderProfile, $at));
    }

    /**
     * A super administrator attaches the sign-up to an account that already uses Prospecter: the person who signed up
     * joins it with the given empty profile and the roles they work with, instead of opening an account.
     *
     * @param list<Role> $roles
     */
    public function attachTo(AccountId $account, ProfileId $memberProfile, array $roles, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(SignUpIntent::Attach);
        self::ensureAWorkingRoleAmong($roles);
        $this->status = SignUpStatus::Accepted;
        $this->modifiedAt = $at;
        $this->recordThat(new SignUpAttached($account, $this->id, $memberProfile, array_map(static fn (Role $role): string => $role->value, $roles), $at));
    }

    /**
     * A super administrator refuses the sign-up: no account opens, and the person may sign up again.
     */
    public function refuse(\DateTimeImmutable $at): void
    {
        $this->ensurePossible(SignUpIntent::Refuse);
        $this->status = SignUpStatus::Refused;
        $this->modifiedAt = $at;
        $this->recordThat(new SignUpRefused($this->accountId, $this->id, $at));
    }

    /**
     * A super administrator freezes the sign-up: no account opens, and the sign-up may be accepted or refused later.
     */
    public function freeze(\DateTimeImmutable $at): void
    {
        $this->ensurePossible(SignUpIntent::Freeze);
        $this->status = SignUpStatus::Frozen;
        $this->modifiedAt = $at;
        $this->recordThat(new SignUpFrozen($this->accountId, $this->id, $at));
    }

    /**
     * The person whose sign-up was refused signs their organization up again: the sign-up waits for their email's
     * confirmation once more, under the same id.
     */
    public function signUpAgain(LegalIdentity $legalIdentity, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(SignUpIntent::SignUpAgain);
        self::ensureCorporateName($legalIdentity);
        $this->legalIdentity = $legalIdentity;
        ++$this->attempts;
        $this->status = SignUpStatus::AwaitingConfirmation;
        $this->modifiedAt = $at;
        $this->recordThat(new OrganizationSignedUpAgain($this->accountId, $this->id, $at));
    }

    /**
     * @throws SignUpWithoutCorporateName
     */
    private static function ensureCorporateName(LegalIdentity $legalIdentity): void
    {
        if (!$legalIdentity->hasCorporateName()) {
            throw SignUpWithoutCorporateName::because('A sign-up needs its organization\'s corporate name', 'corporateName');
        }
    }

    /**
     * @param list<Role> $roles
     *
     * @throws MemberWithoutRole
     */
    private static function ensureAWorkingRoleAmong(array $roles): void
    {
        if (!WorkingRole::isAmong(...$roles)) {
            throw MemberWithoutRole::noWorkingRole();
        }
    }

    /**
     * @throws SignUpIntentNotOffered
     */
    private function ensurePossible(SignUpIntent $intent): void
    {
        if (!in_array($intent, SignUpPossibilities::given($this->status), true)) {
            throw SignUpIntentNotOffered::because('The sign-up does not offer this in its status', context: ['signUp' => $this->id->value, 'status' => $this->status->value, 'intent' => $intent->name]);
        }
    }
}
