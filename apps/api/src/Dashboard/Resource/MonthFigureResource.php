<?php

declare(strict_types=1);

namespace App\Dashboard\Resource;

/**
 * A month, written `YYYY-MM`, and how many held exchanges my organization kept in it.
 */
final readonly class MonthFigureResource
{
    public function __construct(
        public string $month,
        public int $exchanges,
    ) {
    }
}
