<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Calendar;

use Prospecter\Core\Connectors\Domain\Model\ConnectionState;
use Prospecter\Core\Connectors\Domain\Rule\LiveConnection;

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

    public function pending(): ExchangeSync
    {
        return ExchangeSync::pending($this->provider, null, LiveConnection::is($this->myConnection));
    }
}
