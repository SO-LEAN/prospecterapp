<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

/**
 * The days a sales calendar covers: a year, or one of its months.
 */
final readonly class SalesPeriod
{
    public function __construct(
        public int $year,
        public ?int $month = null,
    ) {
    }

    /**
     * Whether the period holds a day ("2026-04-03").
     */
    public function holds(string $day): bool
    {
        return str_starts_with($day, null === $this->month ? (string) $this->year : sprintf('%d-%02d', $this->year, $this->month));
    }
}
