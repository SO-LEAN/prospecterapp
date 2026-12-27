<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\LogCampaignExchange;

final readonly class LogCampaignExchange
{
    public function __construct(
        public string $prospectorId,
        public string $id,
        public string $campaignId,
        public string $personId,
        public \DateTimeImmutable $occurredAt,
        public ?string $text,
        public bool $missed,
        public \DateTimeImmutable $executedAt,
        public ?string $messageId = null,
        public ?string $linkedInConversation = null,
        public bool $noteOnce = false,
        public bool $byAnAI = false,
    ) {
    }
}
