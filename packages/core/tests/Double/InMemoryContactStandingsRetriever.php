<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts\ContactRange;
use Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts\ListedContact;
use Prospecter\Core\Prospecting\Application\Port\ContactStandingsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactStanding;
use Prospecter\Core\Prospecting\Domain\Model\Milestone;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The DynamoDB retriever in the scenarios. It reads the contacts' follow-ups the repository saved, and reads a range
 * as its index lists it.
 */
final readonly class InMemoryContactStandingsRetriever implements ContactStandingsRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    /**
     * @param list<ContactId> $contacts
     */
    public function of(AccountId $accountId, array $contacts): array
    {
        $asked = array_map(static fn (ContactId $contact): string => $contact->value, $contacts);

        return array_values(array_filter($this->listedIn($accountId), static fn (ListedContact $contact): bool => in_array($contact->personId, $asked, true)));
    }

    public function inRange(AccountId $accountId, ContactRange $range, ?ListedContact $after, int $limit): array
    {
        $held = array_values(array_filter($this->listedIn($accountId), $range->holds(...)));
        usort($held, $range->compare(...));
        $from = null === $after ? 0 : (array_find_key($held, static fn (ListedContact $contact): bool => $range->compare($contact, $after) > 0) ?? count($held));

        return array_slice($held, $from, $limit);
    }

    /**
     * @return list<ListedContact>
     */
    private function listedIn(AccountId $accountId): array
    {
        $listed = [];
        foreach ($this->database->contactFollowUpsOf($accountId) as $followUp) {
            $standing = $followUp->standing();
            if (null !== $standing) {
                $listed[] = self::listed($followUp, $standing);
            }
        }

        return $listed;
    }

    private static function listed(ContactFollowUp $followUp, ContactStanding $standing): ListedContact
    {
        return new ListedContact(
            $followUp->contact()->value,
            $standing->knownSince,
            StateOf::the($followUp)->objectOrNull('lastConversation', Milestone::class)?->at,
            $standing->interlocutorOfAnOpenOpportunity,
            $standing->holder?->value,
        );
    }
}
