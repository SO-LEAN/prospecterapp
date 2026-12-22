<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ViewFigures;

final readonly class StageFigure
{
    public function __construct(
        public string $stage,
        public int $passages,
        public ?float $averageDays,
    ) {
    }
}
