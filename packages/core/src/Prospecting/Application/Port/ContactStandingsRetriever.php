<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts\ContactRange;
use Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts\ListedContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface ContactStandingsRetriever
{
    /**
     * @param list<ContactId> $contacts
     *
     * @return list<ListedContact> in no order
     */
    public function of(AccountId $accountId, array $contacts): array;

    /**
     * @return list<ListedContact> in the range's order
     */
    public function inRange(AccountId $accountId, ContactRange $range, ?ListedContact $after, int $limit): array;
}
