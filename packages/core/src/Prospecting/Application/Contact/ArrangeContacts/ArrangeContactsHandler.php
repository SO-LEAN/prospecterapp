<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts;

use Prospecter\Core\Prospecting\Application\Port\ContactStandingsRetriever;
use Prospecter\Core\Prospecting\Contract\Service\ArrangeContacts\ArrangeContacts;
use Prospecter\Core\Prospecting\Contract\Service\ArrangeContacts\ArrangeContactsOutput;
use Prospecter\Core\Prospecting\Contract\Service\ArrangeContacts\ArrangeContactsService;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the account's contacts range after range from the cursor, keeping those the arrangement keeps, until the
 * slice is full. The persons another context found are read by their keys, then ordered the same way. A cursor no
 * longer listed ends the list.
 */
final readonly class ArrangeContactsHandler implements QueryHandler, ArrangeContactsService
{
    public function __construct(private ContactStandingsRetriever $contactStandingsRetriever, private Prospectors $prospectors)
    {
    }

    public function __invoke(ArrangeContacts $query, ArrangeContactsOutput $output): void
    {
        $asker = $this->prospectors->prospectorFrom(new MemberId($query->memberId));
        $arrangement = new ContactArrangement($query->order, array_map(Temperature::from(...), $query->temperatures), $query->asOf, $query->withoutOthersContacts ? $asker->id : null);
        $found = null === $query->personIds
            ? $this->listed($asker->accountId, $arrangement, $query->after, $query->max)
            : $this->amongFound($asker->accountId, $arrangement, $query->personIds, $query->after, $query->max);
        $slice = array_slice($found, 0, $query->max);

        $output->present(array_map(static fn (ListedContact $contact): string => $contact->personId, $slice), count($found) > $query->max ? array_last($slice)?->personId : null);
    }

    /**
     * @return list<ListedContact> the contacts after the cursor, one more than the slice when a next slice follows
     */
    private function listed(AccountId $accountId, ContactArrangement $arrangement, ?string $after, int $max): array
    {
        $cursor = null === $after ? null : $this->contactStandingsRetriever->of($accountId, [new ContactId($after)])[0] ?? null;
        $from = null === $after ? 0 : (null !== $cursor && $arrangement->keeps($cursor) ? $arrangement->rangeOf($cursor) : null);
        $found = [];

        foreach (null === $from ? [] : array_slice($arrangement->ranges(), $from) as $range) {
            do {
                $read = $this->contactStandingsRetriever->inRange($accountId, $range, $cursor, $max + 1);
                $found = [...$found, ...array_filter($read, $arrangement->keeps(...))];
                $cursor = array_last($read);
            } while (count($read) > $max && count($found) <= $max);

            if (count($found) > $max) {
                break;
            }
            $cursor = null;
        }

        return $found;
    }

    /**
     * @param list<string> $personIds
     *
     * @return list<ListedContact> the persons found after the cursor, one more than the slice when a next slice follows
     */
    private function amongFound(AccountId $accountId, ContactArrangement $arrangement, array $personIds, ?string $after, int $max): array
    {
        $listed = $this->contactStandingsRetriever->of($accountId, array_map(static fn (string $id): ContactId => new ContactId($id), $personIds));
        $contacts = $arrangement->sorted(array_values(array_filter($listed, $arrangement->keeps(...))));
        $from = null === $after ? 0 : (array_find_key($contacts, static fn (ListedContact $contact): bool => $contact->personId === $after) ?? count($contacts)) + 1;

        return array_slice($contacts, $from, $max + 1);
    }
}
