<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\LogOrganizationExchange;

final readonly class LogOrganizationExchange
{
    /**
     * @param string|null $personId  none for the organization itself (ADR 0076)
     * @param string      $channel   a `Channel` value
     * @param string      $direction a `Direction` value
     */
    public function __construct(
        public string $prospectorId,
        public string $id,
        public string $organizationId,
        public ?string $personId,
        public string $channel,
        public string $direction,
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
