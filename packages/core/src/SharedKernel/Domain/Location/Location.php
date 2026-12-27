<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Location;

/**
 * In Paris, Lyon and Marseille, the geocoder gives the arrondissement's code (ADR 0142).
 */
final readonly class Location
{
    public function __construct(
        public GeoPoint $point,
        public string $municipalityCode,
    ) {
    }
}
