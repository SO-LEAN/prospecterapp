<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda;

use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Model\Slot;

/**
 * The exchanges a prospector planned near a slot, with who they are with. Its client asks which of them overlap the
 * slot.
 */
final readonly class OverlappingExchanges
{
    /**
     * @param list<ExchangeInTimeline> $planned the exchanges planned in the window where an exchange may overlap the
     *                                          slot, whose interlocutor is still known, the soonest first
     */
    public function __construct(public array $planned, public Interlocutors $interlocutors)
    {
    }

    /**
     * The duration is in minutes. It is half an hour when none is given.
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
