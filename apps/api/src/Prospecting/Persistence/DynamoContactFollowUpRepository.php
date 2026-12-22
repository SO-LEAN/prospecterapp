<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Revision;
use App\Shared\Persistence\Table;
use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Repository\ContactFollowUpRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Keeps each contact's follow-up under `CONTACT_FOLLOW_UPS#<account>` / `CONTACT#<id>`, listed in the contacts' list by
 * the keys of `ContactStandingKeys` while the account knows the contact. A follow-up is written under the lock of the
 * revision it read (ADR 0181).
 */
final readonly class DynamoContactFollowUpRepository implements ContactFollowUpRepository
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function save(ContactFollowUp $followUp): void
    {
        $partition = FollowUpKeys::ofContactsOf($followUp->accountId()->value);
        $sortKey = FollowUpKeys::contact($followUp->contact()->value);
        $stored = $this->prospectingTable->item($partition, $sortKey);

        $document = ContactFollowUpDocument::of($followUp);
        $listed = ContactFollowUpDocument::listed($document);

        $this->prospectingTable->transact([$this->prospectingTable->revising([
            'PK' => $partition,
            'SK' => $sortKey,
            'followUp' => $document,
            Revision::ATTRIBUTE => Revision::after($stored),
        ] + (null === $listed ? [] : ContactStandingKeys::of($followUp->accountId()->value, $listed)))]);
    }

    /**
     * @param list<ContactId> $contacts
     */
    public function ofContacts(AccountId $accountId, array $contacts): array
    {
        $partition = FollowUpKeys::ofContactsOf($accountId->value);
        $items = $this->prospectingTable->items(array_map(static fn (ContactId $contact): array => [$partition, FollowUpKeys::contact($contact->value)], $contacts));

        return array_map(static fn (array $item): ContactFollowUp => ContactFollowUpDocument::followUp($item['followUp']), $items);
    }
}
