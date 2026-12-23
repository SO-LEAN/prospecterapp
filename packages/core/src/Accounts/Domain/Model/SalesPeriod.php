<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

final readonly class SalesPeriod
{
    public function __construct(
        public int $year,
        public ?int $month = null,
    ) {
    }

    /** @param string $day a day, as "2026-04-03" */
    public function holds(string $day): bool
    {
        return str_starts_with($day, null === $this->month ? (string) $this->year : sprintf('%d-%02d', $this->year, $this->month));
    }

    /** @param string $until the day school starts again */
    public function overlaps(string $from, string $until): bool
    {
        return $from < $this->firstDayAfter() && $until > $this->firstDay();
    }

    private function firstDay(): string
    {
        return sprintf('%d-%02d-01', $this->year, $this->month ?? 1);
    }

    private function firstDayAfter(): string
    {
        return new \DateTimeImmutable($this->firstDay())->modify(null === $this->month ? '+1 year' : '+1 month')->format('Y-m-d');
    }
}
