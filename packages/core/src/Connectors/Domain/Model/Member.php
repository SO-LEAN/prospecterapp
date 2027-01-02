<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

use Prospecter\Core\Connectors\Domain\Exception\NotTheAdministrator;
use Prospecter\Core\SharedKernel\Domain\Exception\PersonalDataManagersOnly;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

final readonly class Member
{
    public function __construct(
        public MemberId $id,
        public AccountId $accountId,
        private bool $administers,
        public ?int $reminderMinutesBefore,
        public bool $managesPersonalData,
        public string $personId,
        public Language $language,
        public ?string $firstName = null,
    ) {
    }

    #[\NoDiscard]
    public function presentedAs(?string $firstName): self
    {
        return new self($this->id, $this->accountId, $this->administers, $this->reminderMinutesBefore, $this->managesPersonalData, $this->personId, $this->language, $firstName);
    }

    /**
     * A mailbox's e-mails are personal data (ADR 0081, 0154).
     *
     * @throws PersonalDataManagersOnly
     */
    public function ensureMayCatchUpMail(): void
    {
        if (!$this->mayCatchUpMail()) {
            throw PersonalDataManagersOnly::because('Only a member allowed to manage personal data can reimport e-mails from their mailbox');
        }
    }

    public function mayCatchUpMail(): bool
    {
        return $this->managesPersonalData;
    }

    /**
     * @throws NotTheAdministrator
     */
    public function administeredAccount(): AccountId
    {
        return $this->administers ? $this->accountId : throw NotTheAdministrator::ofTheClients();
    }
}
