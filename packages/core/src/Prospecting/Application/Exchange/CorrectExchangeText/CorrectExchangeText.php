<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\CorrectExchangeText;

final readonly class CorrectExchangeText
{
    public function __construct(
        public string $prospectorId,
        public string $id,
        public ?string $text,
        public \DateTimeImmutable $executedAt,
        public bool $redacted = false,
    ) {
    }
}
