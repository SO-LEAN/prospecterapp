<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ViewExchange;

/**
 * Keeps the answer unchanged, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptExchange implements ViewExchangeOutput
{
    public private(set) ExchangeDetail $exchange;

    public function present(ExchangeDetail $exchange): void
    {
        $this->exchange = $exchange;
    }
}
