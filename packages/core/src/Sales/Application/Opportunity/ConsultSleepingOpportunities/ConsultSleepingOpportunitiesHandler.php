<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities;

use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Port\ExchangeMomentsRetriever;
use Prospecter\Core\Sales\Application\Port\OpportunitySheetRetriever;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\Sales\Domain\Rule\Asleep;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ConsultSleepingOpportunitiesHandler implements QueryHandler
{
    public function __construct(
        private OpportunitySheetRetriever $opportunities,
        private Sellers $sellers,
        private ExchangeMomentsRetriever $exchangeMoments,
    ) {
    }

    public function __invoke(ConsultSleepingOpportunities $query, ConsultSleepingOpportunitiesOutput $output): void
    {
        $accountId = $this->sellers->accountOf(new MemberId($query->memberId));
        $open = $this->opportunities->openOf($accountId);
        $exchangeMoments = $this->exchangeMoments->momentsOf($accountId, self::linkedExchangesOf($open));
        $sleeping = [];
        foreach ($open as $opportunity) {
            $daysAsleep = Asleep::forDays(self::lastActivityOf($opportunity, $exchangeMoments), $query->at, $query->asleepAfterDays);
            if (null !== $daysAsleep) {
                $sleeping[] = self::sleeping($opportunity, $daysAsleep);
            }
        }

        $output->present(new SleepingOpportunities(self::longestAsleepFirst($sleeping), $query->asleepAfterDays));
    }

    /**
     * @param list<OpportunitySheet> $opportunities
     *
     * @return list<string>
     */
    private static function linkedExchangesOf(array $opportunities): array
    {
        return array_values(array_unique(array_merge(...array_map(static fn (OpportunitySheet $opportunity): array => $opportunity->exchangeIds, $opportunities))));
    }

    /**
     * Its own last activity, or the moment of an exchange linked to it when that comes later, even one still to come.
     *
     * @param array<string, \DateTimeImmutable> $exchangeMoments by exchange id
     */
    private static function lastActivityOf(OpportunitySheet $opportunity, array $exchangeMoments): \DateTimeImmutable
    {
        $linked = array_values(array_intersect_key($exchangeMoments, array_flip($opportunity->exchangeIds)));

        return max([$opportunity->lastActivityAt, ...$linked]);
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
