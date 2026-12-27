<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ViewFigures;

final readonly class RegionFigure
{
    public function __construct(
        public string $code,
        public string $name,
        public int $organizations,
    ) {
    }
}
