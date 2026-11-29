<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ForgetCampaignOfExchange;

final readonly class ForgetCampaignOfExchange
{
    public function __construct(
        public string $exchangeId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
