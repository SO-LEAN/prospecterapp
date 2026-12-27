<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\ViewHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface FollowUpSourceRetriever
{
    /**
     * After the moment, and before it back to the latest conversation (`TrackedExchange::isAConversation()`), or all of
     * them without one. The timeline may lag behind the latest changes.
     *
     * @return list<HeldExchange>
     */
    public function exchangesOf(AccountId $accountId, OrganizationId $organization, \DateTimeImmutable $asOf): array;
}
