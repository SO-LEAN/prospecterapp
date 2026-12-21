<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Calendar;

use Prospecter\Core\Connectors\Domain\Model\ConnectionState;
use Prospecter\Core\Connectors\Domain\Rule\LiveConnection;

/**
 * An exchange as my calendar at a provider holds it, while I have a connection there: where its push stands, kept by
 * its entry, and my connection's state (ADR 0133).
 */
final readonly class ExchangeInMyCalendar
{
    public function __construct(
        private string $provider,
        private ConnectionState $myConnection,
        private ?ExchangeSync $kept,
    ) {
    }

    /**
     * None while nothing of the exchange was pushed into my calendar.
     */
    public function sync(): ?ExchangeSync
    {
        return $this->kept?->withMyConnection(LiveConnection::is($this->myConnection));
    }

    /**
     * The push of an exchange still to come that was never pushed.
     */
    public function pending(): ExchangeSync
    {
        return ExchangeSync::pending($this->provider, null, LiveConnection::is($this->myConnection));
    }
}
