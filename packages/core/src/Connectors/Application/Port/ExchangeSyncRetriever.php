<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Port;

use Prospecter\Core\Connectors\Application\Calendar\ExchangeInMyCalendar;
use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads an exchange's push state from its entry, with the member's connection, without restoring them (ADR 0088,
 * 0133).
 */
interface ExchangeSyncRetriever
{
    /**
     * None while the member has no connection at the provider.
     */
    public function inMyCalendar(ExchangeId $exchange, MemberId $member, Provider $provider): ?ExchangeInMyCalendar;
}
