<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Port;

use Prospecter\Core\SharedKernel\Domain\Location\Location;

interface GeoLocation
{
    public function find(string $address): ?Location;
}
