<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities;

/**
 * The account's open opportunities that sleep, the one asleep the longest first.
 */
final readonly class SleepingOpportunities
{
    /**
     * @param list<SleepingOpportunity> $opportunities
     * @param int                       $asleepAfterDays the days without activity after which an opportunity sleeps
     */
    public function __construct(
        public array $opportunities,
        public int $asleepAfterDays,
    ) {
    }
}
