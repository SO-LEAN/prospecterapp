<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange;

final readonly class FirstCampaignExchange
{
    public function __construct(
        public string $contactId,
        public \DateTimeImmutable $at,
    ) {
    }
}
