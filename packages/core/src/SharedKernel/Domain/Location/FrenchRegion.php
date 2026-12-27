<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Location;

final readonly class FrenchRegion
{
    public function __construct(
        public string $code,
        public string $name,
    ) {
    }
}
