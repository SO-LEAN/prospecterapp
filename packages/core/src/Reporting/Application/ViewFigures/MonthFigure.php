<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ViewFigures;

final readonly class MonthFigure
{
    public function __construct(
        public string $month,
        public int $exchanges,
    ) {
    }
}
