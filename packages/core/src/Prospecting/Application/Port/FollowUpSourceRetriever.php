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
     * Returns the organization's last exchange held (done or missed) before the moment, and its exchanges still
     * planned after that last exchange held, whether they are to come or have passed. The timeline may lag behind the
     * latest changes.
     *
     * @return list<HeldExchange>
     */
    public function exchangesOf(AccountId $accountId, OrganizationId $organization, \DateTimeImmutable $asOf): array;
}
