<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Event;

/**
 * The operations erased the campaign the exchange was logged for, so the exchange names no campaign any more. No
 * member did it.
 *
 * @extends ExchangeEvent<null>
 */
final readonly class ExchangeCampaignForgotten extends ExchangeEvent
{
}
