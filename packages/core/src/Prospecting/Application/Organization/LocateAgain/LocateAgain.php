<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\LocateAgain;

final readonly class LocateAgain
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
