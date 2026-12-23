<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Exception\PersonalDataManagersOnly;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class Reader
{
    public function __construct(
        public MemberId $id,
        public AccountId $accountId,
        public PersonId $personId,
        public bool $readsPersonalData,
    ) {
    }

    /**
     * @return list<ContactsIntent>
     */
    public function contactsIntents(): array
    {
        return $this->readsPersonalData ? ContactsIntent::cases() : [ContactsIntent::SearchByText];
    }

    /** A reader of masked emails could guess them from what a search finds (ADR 0129). */
    public function searchesTheEmails(): bool
    {
        return $this->readsPersonalData;
    }

    /** A search by name would reveal a name that the reader reads masked (ADR 0129). */
    public function readsTheNames(): bool
    {
        return $this->readsPersonalData;
    }

    /** A reader of masked data could guess what they cannot read from what an identification finds (ADR 0173). */
    public function identifiesByPersonalData(): bool
    {
        return $this->readsPersonalData;
    }

    /**
     * @throws PersonalDataManagersOnly
     */
    public function ensureMayRecognizeByPhoneNumber(): void
    {
        if (!in_array(ContactsIntent::RecognizeCaller, $this->contactsIntents(), true)) {
            throw PersonalDataManagersOnly::because('Only a member allowed to manage personal data can recognize a person by their phone number', 'phoneNumber');
        }
    }
}
