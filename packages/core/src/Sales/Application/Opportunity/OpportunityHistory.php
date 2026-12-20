<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity;

/**
 * A slice of the member's closed opportunities, the last closed first.
 */
final readonly class OpportunityHistory
{
    /**
     * @param list<OpportunitySheet> $opportunities
     * @param string|null            $next          the last opportunity shown, when more follow it
     */
    public function __construct(
        public array $opportunities,
        public ?string $next,
    ) {
    }

    /**
     * The slice that follows the last opportunity read among those the filter keeps, or the first slice when the
     * history does not hold it.
     *
     * @param list<OpportunitySheet> $closed an account's closed opportunities, in no order
     */
    public static function lastClosedFirst(array $closed, HistoryFilter $filter, ?string $after, int $max): self
    {
        $kept = array_values(array_filter($closed, static fn (OpportunitySheet $opportunity): bool => self::hasTheOutcome($opportunity, $filter->outcome) && self::closedInThePeriod($opportunity, $filter)));
        usort($kept, self::byLastClosed(...));
        $first = self::rankAfter($after, $kept);
        $slice = array_slice($kept, $first, $max);

        return new self($slice, count($kept) > $first + count($slice) ? array_last($slice)?->id : null);
    }

    private static function hasTheOutcome(OpportunitySheet $opportunity, ?string $outcome): bool
    {
        return null === $outcome || $outcome === $opportunity->outcome;
    }

    /**
     * From the first day's start to the last day's end, both on the reader's clock.
     */
    private static function closedInThePeriod(OpportunitySheet $opportunity, HistoryFilter $filter): bool
    {
        $closedAt = $opportunity->closedAt ?? throw new \LogicException('A closed opportunity has its closing moment');

        return (null === $filter->closedFrom || $closedAt >= $filter->closedFrom)
            && (null === $filter->closedTo || $closedAt < $filter->closedTo->modify('+1 day'));
    }

    /**
     * The last closed first, the newest one first among those closed at once.
     */
    private static function byLastClosed(OpportunitySheet $one, OpportunitySheet $other): int
    {
        return [$other->closedAt, $other->id] <=> [$one->closedAt, $one->id];
    }

    /**
     * @param list<OpportunitySheet> $kept
     */
    private static function rankAfter(?string $opportunity, array $kept): int
    {
        $rank = array_find_key($kept, static fn (OpportunitySheet $shown): bool => $shown->id === $opportunity);

        return null === $rank ? 0 : $rank + 1;
    }
}
