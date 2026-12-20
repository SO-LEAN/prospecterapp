<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda;

use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeIntent;

/**
 * A prospector's day and what comes after it, with who the exchanges are with. Its client asks which of the day's
 * exchanges are to handle at the time of reading.
 */
final readonly class MyDay
{
    public const int NEXT_EXCHANGES = 5;

    /**
     * @param list<ExchangeInTimeline> $today    the exchanges the prospector planned in the day and still has planned, the
     *                                           soonest first
     * @param list<ExchangeInTimeline> $next     the first exchanges they planned after the day, the soonest first
     * @param int                      $upcoming every exchange they still have planned after the time of reading
     */
    public function __construct(public array $today, public array $next, public Interlocutors $interlocutors, public int $upcoming)
    {
    }

    /**
     * `ExchangePossibilities` offers to mark an exchange done or missed under the same condition: once its time has
     * come.
     *
     * @return list<string> the ids of the day's exchanges to mark done or missed at that time
     */
    #[\NoDiscard]
    public function toHandleAt(\DateTimeImmutable $at): array
    {
        return HolderIntents::offering(ExchangeIntent::MarkExchangeDone, $this->today, $at);
    }
}
