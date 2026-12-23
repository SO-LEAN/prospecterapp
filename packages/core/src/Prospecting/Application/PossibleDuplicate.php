<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application;

final readonly class PossibleDuplicate
{
    public function __construct(
        public string $id,
        public string $fullName,
    ) {
    }
}
