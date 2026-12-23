<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Location;

final readonly class FrenchMunicipality
{
    public function __construct(
        public string $department,
        public FrenchRegion $region,
        public ?string $area,
    ) {
    }
}
