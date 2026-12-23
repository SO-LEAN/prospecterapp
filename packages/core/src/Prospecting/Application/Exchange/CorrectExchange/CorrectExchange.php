<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\CorrectExchange;

final readonly class CorrectExchange
{
    /**
     * @param string $channel   a `Channel` value
     * @param string $direction a `Direction` value
     */
    public function __construct(
        public string $prospectorId,
        public string $id,
        public string $channel,
        public string $direction,
        public \DateTimeImmutable $occurredAt,
        public ?string $text,
        public bool $missed,
        public \DateTimeImmutable $executedAt,
        public bool $redacted = false,
    ) {
    }
}
