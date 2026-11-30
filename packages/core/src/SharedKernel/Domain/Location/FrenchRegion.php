<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Location;

/**
 * A French region, by its INSEE code and its name.
 */
final readonly class FrenchRegion
{
    public function __construct(
        public string $code,
        public string $name,
    ) {
    }
}
