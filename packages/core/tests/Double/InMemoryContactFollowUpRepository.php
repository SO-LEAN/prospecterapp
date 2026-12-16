<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Repository\ContactFollowUpRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class InMemoryContactFollowUpRepository implements ContactFollowUpRepository
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function save(ContactFollowUp $followUp): void
    {
        $this->database->storeContactFollowUp($followUp);
    }

    /**
     * @param list<ContactId> $contacts
     */
    public function ofContacts(AccountId $accountId, array $contacts): array
    {
        return array_values(array_filter(array_map(fn (ContactId $contact): ?ContactFollowUp => $this->database->contactFollowUp($accountId, $contact), $contacts)));
    }
}
