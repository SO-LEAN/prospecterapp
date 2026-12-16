<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities;

use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\SleepingDays;
use Prospecter\Core\Sales\Application\Port\OpportunitySheetRetriever;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ConsultSleepingOpportunitiesHandler implements QueryHandler
{
    public function __construct(
        private OpportunitySheetRetriever $opportunities,
        private Sellers $sellers,
        private SleepingDays $sleepingDays,
    ) {
    }

    public function __invoke(ConsultSleepingOpportunities $query, ConsultSleepingOpportunitiesOutput $output): void
    {
        $accountId = $this->sellers->accountOf(new MemberId($query->memberId));
        $open = $this->opportunities->openOf($accountId);
        $daysAsleep = $this->sleepingDays->of($accountId, $open, $query->at, $query->asleepAfterDays);
        $sleeping = array_values(array_filter($open, static fn (OpportunitySheet $opportunity): bool => isset($daysAsleep[$opportunity->id])));

        $output->present(new SleepingOpportunities(
            self::longestAsleepFirst(array_map(static fn (OpportunitySheet $opportunity): SleepingOpportunity => self::sleeping($opportunity, $daysAsleep[$opportunity->id]), $sleeping)),
            $query->asleepAfterDays,
        ));
    }

    private static function sleeping(OpportunitySheet $opportunity, int $daysAsleep): SleepingOpportunity
    {
        return new SleepingOpportunity($opportunity->id, $opportunity->name, $opportunity->organizationId, $opportunity->stage, $daysAsleep);
    }

    /**
     * By name among those asleep for as long.
     *
     * @param list<SleepingOpportunity> $sleeping
     *
     * @return list<SleepingOpportunity>
     */
    private static function longestAsleepFirst(array $sleeping): array
    {
        usort($sleeping, static fn (SleepingOpportunity $one, SleepingOpportunity $other): int => [$other->daysAsleep, $one->name] <=> [$one->daysAsleep, $other->name]);

        return $sleeping;
    }
}
