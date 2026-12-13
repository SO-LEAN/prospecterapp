<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ConsultFigures;

/**
 * How long an account's opportunities stay in a stage, by the stage's code: the passages that ended, and their average
 * length in days, to one decimal. A stage no opportunity left has no average.
 */
final readonly class StageFigure
{
    public function __construct(
        public string $stage,
        public int $passages,
        public ?float $averageDays,
    ) {
    }
}
