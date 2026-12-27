<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda;

use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Model\Slot;

final readonly class OverlappingExchanges
{
    /**
     * @param list<ExchangeInTimeline> $planned the soonest first
     */
    public function __construct(public array $planned, public Interlocutors $interlocutors)
    {
    }

    /**
     * @param ?int $durationInMinutes half an hour when null
     *
     * @return list<ExchangeInTimeline> the soonest first
     */
    #[\NoDiscard]
    public function overlapping(\DateTimeImmutable $startsAt, ?int $durationInMinutes): array
    {
        $slot = new Slot($startsAt, Duration::inMinutes($durationInMinutes));

        return array_values(array_filter($this->planned, static fn (ExchangeInTimeline $exchange): bool => $slot->overlaps(new Slot($exchange->occurredAt, Duration::inMinutes($exchange->durationInMinutes)))));
    }
}
