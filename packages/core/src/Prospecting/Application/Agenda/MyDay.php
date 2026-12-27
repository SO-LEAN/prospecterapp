<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda;

use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeIntent;

final readonly class MyDay
{
    public const int NEXT_EXCHANGES = 5;

    /**
     * @param list<ExchangeInTimeline> $today the soonest first
     * @param list<ExchangeInTimeline> $next  the soonest first
     */
    public function __construct(public array $today, public array $next, public Interlocutors $interlocutors, public int $upcoming)
    {
    }

    /**
     * @return list<string> exchange ids
     */
    #[\NoDiscard]
    public function toHandleAt(\DateTimeImmutable $at): array
    {
        return HolderIntents::offering(ExchangeIntent::MarkExchangeDone, $this->today, $at);
    }
}
