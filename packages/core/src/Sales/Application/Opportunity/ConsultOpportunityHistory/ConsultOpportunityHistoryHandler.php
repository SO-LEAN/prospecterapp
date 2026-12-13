<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunityHistory;

use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Port\OpportunitySheetRetriever;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ConsultOpportunityHistoryHandler implements QueryHandler
{
    private const int PER_SLICE = 20;

    public function __construct(
        private OpportunitySheetRetriever $opportunities,
        private Sellers $sellers,
    ) {
    }

    public function __invoke(ConsultOpportunityHistory $query, ConsultOpportunityHistoryOutput $output): void
    {
        $closed = array_filter(
            $this->opportunities->closedOf($this->sellers->accountOf(new MemberId($query->memberId))),
            static fn (OpportunitySheet $opportunity): bool => self::hasTheOutcome($opportunity, $query->outcome) && self::closedInThePeriod($opportunity, $query),
        );
        usort($closed, self::lastClosedFirst(...));
        $first = self::rankAfter($query->after, $closed);
        $slice = array_slice($closed, $first, self::PER_SLICE);

        $output->present(new OpportunityHistory($slice, count($closed) > $first + count($slice) ? array_last($slice)?->id : null));
    }

    /**
     * The rank that follows the opportunity, or the first one when the history does not hold it.
     *
     * @param list<OpportunitySheet> $closed
     */
    private static function rankAfter(?string $opportunity, array $closed): int
    {
        $rank = array_find_key($closed, static fn (OpportunitySheet $shown): bool => $shown->id === $opportunity);

        return null === $rank ? 0 : $rank + 1;
    }

    private static function hasTheOutcome(OpportunitySheet $opportunity, ?string $outcome): bool
    {
        return null === $outcome || $outcome === $opportunity->outcome;
    }

    /**
     * From the first day's start to the last day's end, both on the reader's clock.
     */
    private static function closedInThePeriod(OpportunitySheet $opportunity, ConsultOpportunityHistory $query): bool
    {
        $closedAt = $opportunity->closedAt ?? throw new \LogicException('A closed opportunity has its closing moment');

        return (null === $query->closedFrom || $closedAt >= $query->closedFrom->setTime(0, 0))
            && (null === $query->closedTo || $closedAt < $query->closedTo->setTime(0, 0)->modify('+1 day'));
    }

    /**
     * The last closed first, the newest one first among those closed at once.
     */
    private static function lastClosedFirst(OpportunitySheet $one, OpportunitySheet $other): int
    {
        return [$other->closedAt, $other->id] <=> [$one->closedAt, $one->id];
    }
}
