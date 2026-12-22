<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use Prospecter\Core\Prospecting\Application\Contact\ContactFollowUps;
use Prospecter\Core\Prospecting\Application\Contact\ContactFollowUpSheet;
use Prospecter\Core\Prospecting\Application\Port\ContactFollowUpRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the contacts' follow-ups by their keys in their account's partition, in one batch, from the items that
 * `DynamoContactFollowUpRepository` writes. It does not restore them (ADR 0088).
 */
final readonly class DynamoContactFollowUpRetriever implements ContactFollowUpRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    /**
     * @param list<ContactId> $contacts
     */
    public function ofContacts(AccountId $accountId, array $contacts): ContactFollowUps
    {
        $partition = FollowUpKeys::ofContactsOf($accountId->value);
        $items = $this->prospectingTable->items(array_map(static fn (ContactId $contact): array => [$partition, FollowUpKeys::contact($contact->value)], $contacts));

        return new ContactFollowUps(array_map(static fn (array $item): ContactFollowUpSheet => ContactFollowUpDocument::sheet($item['followUp']), $items));
    }
}
