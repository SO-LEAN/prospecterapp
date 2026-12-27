<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda;

use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;

final readonly class MonthInCalendar
{
    private const string MONTH = 'Y-m';

    /**
     * @param string $month     `Y-m`, on the reader's clock
     * @param int    $exchanges cancelled ones left out
     */
    private function __construct(public string $month, public int $exchanges, public int $upcoming)
    {
    }

    /**
     * @param list<ExchangeInTimeline> $exchanges
     * @param \DateTimeImmutable       $at        on the reader's clock, which tells the month each exchange falls in
     */
    public static function of(string $month, array $exchanges, \DateTimeImmutable $at): self
    {
        $ofTheMonth = array_filter($exchanges, static fn (ExchangeInTimeline $exchange): bool => $exchange->occurredAt->setTimezone($at->getTimezone())->format(self::MONTH) === $month && ExchangeStatus::Cancelled->value !== $exchange->status);
        $upcoming = array_filter($ofTheMonth, static fn (ExchangeInTimeline $exchange): bool => $exchange->occurredAt > $at);

        return new self($month, count($ofTheMonth), count($upcoming));
    }
}
