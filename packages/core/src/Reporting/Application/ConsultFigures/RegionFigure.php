<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ConsultFigures;

/**
 * How many located organizations a French region holds, by the region's INSEE code and name.
 */
final readonly class RegionFigure
{
    public function __construct(
        public string $code,
        public string $name,
        public int $organizations,
    ) {
    }
}
