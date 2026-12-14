<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads, from an organization's timeline, the exchanges its follow-up is computed from (ADR 0088).
 */
interface FollowUpSourceRetriever
{
    /**
     * Returns the organization's exchanges after the moment, and those before it back to its latest conversation
     * (`TrackedExchange::isAConversation()`), or all of them without one. They hold its last exchange held, the
     * exchanges still planned since, and enough to tell its prospecting status. The timeline may lag behind the
     * latest changes.
     *
     * @return list<HeldExchange>
     */
    public function exchangesOf(AccountId $accountId, OrganizationId $organization, \DateTimeImmutable $asOf): array;
}
