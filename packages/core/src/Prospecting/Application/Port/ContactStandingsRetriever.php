<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts\ContactRange;
use Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts\ListedContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the account's contacts from their follow-ups, as the contacts' list shows them, without restoring them (ADR
 * 0088). A contact the account no longer knows is not listed.
 */
interface ContactStandingsRetriever
{
    /**
     * @param list<ContactId> $contacts
     *
     * @return list<ListedContact> those the account lists, in no particular order
     */
    public function of(AccountId $accountId, array $contacts): array;

    /**
     * @return list<ListedContact> at most `limit` contacts the range holds, in its order, after the contact given
     */
    public function inRange(AccountId $accountId, ContactRange $range, ?ListedContact $after, int $limit): array;
}
