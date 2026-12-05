<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ConsultFigures;

/**
 * How many held exchanges an account kept in a month, written `YYYY-MM`.
 */
final readonly class MonthFigure
{
    public function __construct(
        public string $month,
        public int $exchanges,
    ) {
    }
}
