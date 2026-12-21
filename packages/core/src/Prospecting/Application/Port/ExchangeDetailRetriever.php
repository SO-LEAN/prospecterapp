<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\ExchangeDetail;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;

/**
 * Reads an exchange's detail without restoring it (ADR 0088). The detail reads as its reader may read it
 * (`ExchangeReading`). It says what still needs redacting (`ExchangeConformity`). An exchange without a contact comes
 * with the sheet of the organization itself, while it is still known: stopping prospecting erases the organization at
 * once and its exchanges later.
 */
interface ExchangeDetailRetriever
{
    /**
     * @throws UnknownExchange
     */
    public function get(ExchangeId $id, Prospector $reader): ExchangeDetail;
}
