<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Exception\PersonalDataManagersOnly;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

final readonly class Prospector
{
    public function __construct(
        public MemberId $id,
        public AccountId $accountId,
        public bool $managesPersonalData = false,
        public Language $language = Language::French,
    ) {
    }

    /**
     * @throws PersonalDataManagersOnly
     */
    public function ensureMayExchangeWithTheContacts(): void
    {
        if (!$this->managesPersonalData) {
            throw PersonalDataManagersOnly::because('Only a prospector allowed to manage personal data can exchange with contacts');
        }
    }

    public function mayReceiveAContactToAttachFrom(self $holder): bool
    {
        return !$this->id->equals($holder->id) && $this->accountId->equals($holder->accountId) && $this->managesPersonalData;
    }
}
