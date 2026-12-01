<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ConsultCalendar;

use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;

/**
 * The month a calendar shows whole, summed up: its exchanges, and how many of them are still to come.
 */
final readonly class MonthInCalendar
{
    private const string MONTH = 'Y-m';

    /**
     * @param string $month     `Y-m`, on the reader's clock
     * @param int    $exchanges the exchanges the prospector holds in the month, cancelled ones left out
     * @param int    $upcoming  those of them after the reading moment. They are all planned, since no exchange is logged ahead.
     */
    private function __construct(public string $month, public int $exchanges, public int $upcoming)
    {
    }

    /**
     * Sums up a month among the calendar's exchanges. The reading moment is on the reader's clock, which tells the
     * month each exchange falls in.
     *
     * @param list<ExchangeInTimeline> $exchanges
     */
    public static function of(string $month, array $exchanges, \DateTimeImmutable $at): self
    {
        $ofTheMonth = array_filter($exchanges, static fn (ExchangeInTimeline $exchange): bool => $exchange->occurredAt->setTimezone($at->getTimezone())->format(self::MONTH) === $month && ExchangeStatus::Cancelled->value !== $exchange->status);
        $upcoming = array_filter($ofTheMonth, static fn (ExchangeInTimeline $exchange): bool => $exchange->occurredAt > $at);

        return new self($month, count($ofTheMonth), count($upcoming));
    }
}
