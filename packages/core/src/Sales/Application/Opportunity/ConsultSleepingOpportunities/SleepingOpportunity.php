<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities;

/**
 * An open opportunity that sleeps. Sales names its organization by id only: Prospecting names it.
 */
final readonly class SleepingOpportunity
{
    /**
     * @param string $stage      `discovery`, `qualification`, `proposal`, `clientInterviews` or `negotiation`
     * @param int    $daysAsleep the days since its last activity, on the reader's calendar
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $organizationId,
        public string $stage,
        public int $daysAsleep,
    ) {
    }
}
