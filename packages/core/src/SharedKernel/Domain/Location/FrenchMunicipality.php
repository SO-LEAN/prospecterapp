<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Location;

/**
 * Where a French municipality lies: its department, its region, and the attraction area of 50,000 inhabitants or more
 * it belongs to, if any (ADR 0142).
 */
final readonly class FrenchMunicipality
{
    public function __construct(
        public string $department,
        public FrenchRegion $region,
        public ?string $area,
    ) {
    }
}
