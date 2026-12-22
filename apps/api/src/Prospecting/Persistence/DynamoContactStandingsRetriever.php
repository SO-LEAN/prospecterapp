<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts\ContactRange;
use Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts\ListedContact;
use Prospecter\Core\Prospecting\Application\Port\ContactStandingsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads where the contacts stand from their follow-ups' items: by their keys, or range by range through the keys
 * that `ContactStandingKeys` gives them. A slice starts after the contact given by reading from that contact's key on,
 * and leaves it out.
 */
final readonly class DynamoContactStandingsRetriever implements ContactStandingsRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    /**
     * @param list<ContactId> $contacts
     */
    public function of(AccountId $accountId, array $contacts): array
    {
        $partition = FollowUpKeys::ofContactsOf($accountId->value);
        $items = $this->prospectingTable->items(array_map(static fn (ContactId $contact): array => [$partition, FollowUpKeys::contact($contact->value)], $contacts));

        return self::listedIn($items);
    }

    public function inRange(AccountId $accountId, ContactRange $range, ?ListedContact $after, int $limit): array
    {
        $index = ContactStandingKeys::indexOf($range);
        $descending = ContactStandingKeys::readsDescending($range);
        [$lower, $upper] = ContactStandingKeys::boundsOf($range);
        $cursor = null === $after ? null : ContactStandingKeys::sortKeyIn($index, $after);

        if (null !== $cursor) {
            [$lower, $upper] = $descending ? [$lower, min($upper, $cursor)] : [max($lower, $cursor), $upper];
        }

        if ($lower > $upper) {
            return [];
        }

        $items = $this->prospectingTable->queryBetween(ContactStandingKeys::ofAccount($accountId->value), $index, $lower, $upper, $limit + 1, $descending);
        $afterTheCursor = array_values(array_filter($items, static fn (array $item): bool => $cursor !== ($item[$index.'SK'] ?? null)));

        return array_slice(self::listedIn($afterTheCursor), 0, $limit);
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return list<ListedContact>
     */
    private static function listedIn(array $items): array
    {
        return array_values(array_filter(array_map(static fn (array $item): ?ListedContact => ContactFollowUpDocument::listed($item['followUp']), $items)));
    }
}
