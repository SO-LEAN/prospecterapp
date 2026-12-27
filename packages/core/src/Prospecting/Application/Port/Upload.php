<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

final readonly class Upload
{
    public function __construct(
        public int $size,
        public string $mediaType,
    ) {
    }
}
