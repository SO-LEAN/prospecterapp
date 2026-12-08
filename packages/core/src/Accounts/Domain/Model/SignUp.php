<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

use Prospecter\Core\Accounts\Domain\Event\OrganizationSignedUp;
use Prospecter\Core\Accounts\Domain\Event\SignUpConfirmed;
use Prospecter\Core\Accounts\Domain\Exception\SignUpWithoutCorporateName;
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

    private function __construct(
        private readonly SignUpId $id,
        private readonly AccountId $accountId,
        private readonly LegalIdentity $legalIdentity,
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
        if (!$legalIdentity->hasCorporateName()) {
            throw SignUpWithoutCorporateName::because('A sign-up needs its organization\'s corporate name', 'corporateName');
        }

        $signUp = new self($id, $accountId, $legalIdentity, SignUpStatus::AwaitingConfirmation, $at);
        $signUp->recordThat(new OrganizationSignedUp($accountId, $id, $at));

        return $signUp;
    }

    public function id(): SignUpId
    {
        return $this->id;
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
}
