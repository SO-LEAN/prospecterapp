<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\ViewHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface ContactFollowUpSourceRetriever
{
    /**
     * Back to the latest conversation, or all of them without one. The timeline may lag behind the latest changes.
     *
     * @return list<HeldExchange>
     */
    public function exchangesWith(AccountId $accountId, ContactId $contact): array;
}
