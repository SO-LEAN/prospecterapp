<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\PushBackErasureOfContactToAttach;

final readonly class PushBackErasureOfContactToAttach
{
    public function __construct(
        public string $exchangeId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
