<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\Port\AgendaRetriever;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactPresence;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the exchanges that the in-memory repository saved, as the adapter reads a prospector's agenda. The agenda
 * holds the exchanges the prospector planned, sorted by their moment then their id, the soonest first.
 */
final readonly class InMemoryAgendaRetriever implements AgendaRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    /**
     * Returns the exchanges the prospector planned that start after `from` and before `until`, soonest first.
     *
     * @return list<ExchangeInTimeline>
     */
    public function plannedBy(Prospector $holder, \DateTimeImmutable $from, \DateTimeImmutable $until): array
    {
        return $this->planned($holder, static fn (\DateTimeImmutable $at): bool => $at > $from && $at < $until);
    }

    /**
     * Returns the exchanges the prospector planned that happen in the period, soonest first. The period's start is
     * included.
     *
     * @return list<ExchangeInTimeline>
     */
    public function plannedIn(Prospector $holder, CalendarPeriod $period): array
    {
        return $this->planned($holder, static fn (\DateTimeImmutable $at): bool => $at >= $period->from && $at < $period->until);
    }

    /**
     * Returns the first `count` exchanges the prospector planned that happen at `from` or later, soonest first.
     *
     * @return list<ExchangeInTimeline>
     */
    public function firstPlannedFrom(Prospector $holder, \DateTimeImmutable $from, int $count): array
    {
        return array_slice($this->planned($holder, static fn (\DateTimeImmutable $at): bool => $at >= $from), 0, $count);
    }

    /**
     * Counts the exchanges the prospector planned that start after `from`.
     */
    public function countPlannedAfter(Prospector $holder, \DateTimeImmutable $from): int
    {
        return count($this->planned($holder, static fn (\DateTimeImmutable $at): bool => $at > $from));
    }

    public function plannedBefore(Prospector $holder, \DateTimeImmutable $until): array
    {
        return $this->planned($holder, static fn (\DateTimeImmutable $at): bool => $at < $until);
    }

    /**
     * @param \Closure(\DateTimeImmutable): bool $happensWhenAsked
     *
     * @return list<ExchangeInTimeline>
     */
    private function planned(Prospector $holder, \Closure $happensWhenAsked): array
    {
        $planned = array_values(array_filter($this->database->exchanges(), static function (Exchange $exchange) use ($holder, $happensWhenAsked): bool {
            $state = StateOf::the($exchange);

            return ExchangeStatus::Planned === $state->object('status', ExchangeStatus::class) && $state->object('createdBy', MemberId::class)->equals($holder->id) && $happensWhenAsked($state->object('facts', ExchangeFacts::class)->occurredAt);
        }));
        usort($planned, static fn (Exchange $a, Exchange $b): int => [StateOf::the($a)->object('facts', ExchangeFacts::class)->occurredAt, (string) $a->id()] <=> [StateOf::the($b)->object('facts', ExchangeFacts::class)->occurredAt, (string) $b->id()]);

        return array_map(static fn (Exchange $exchange): ExchangeInTimeline => InMemoryTimelineRetriever::inTimeline($exchange, ContactPresence::ofTheContact(null !== StateOf::the($exchange)->objectOrNull('contact', ContactId::class), StateOf::the($exchange)->bool('contactForgotten')), $holder), $planned);
    }
}
