<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

final readonly class Task
{
    public function __construct(
        public string $text,
        public Due $due,
    ) {
    }
}
