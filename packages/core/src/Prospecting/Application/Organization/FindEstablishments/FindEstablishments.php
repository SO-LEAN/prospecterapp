<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\FindEstablishments;

final readonly class FindEstablishments
{
    public function __construct(
        public string $name,
    ) {
    }
}
