<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Exchange\ForgetCampaignOfExchange\ForgetCampaignOfExchange;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeCampaignErased;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * Each exchange of an erased campaign forgets it by its own command, so that each fits in its own transaction
 * (ADR 0095).
 */
final readonly class ForgetCampaignOfExchangePolicy implements Policy
{
    public function __invoke(ExchangeCampaignErased $event): ForgetCampaignOfExchange
    {
        return new ForgetCampaignOfExchange(
            exchangeId: $event->exchange->value,
            executedAt: $event->occurredAt,
        );
    }
}
