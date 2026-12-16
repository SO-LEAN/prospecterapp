<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities;

use Prospecter\Core\Sales\Domain\Rule\Asleep;

/**
 * Reads the account's open opportunities that sleep at the reading moment: nothing happened to them for more than the
 * given days, and no exchange linked to them is still to come.
 */
final readonly class ConsultSleepingOpportunities
{
    public const int ASLEEP_AFTER_DAYS = Asleep::AFTER_DAYS;

    /**
     * @param \DateTimeImmutable $at              the reading's moment, on the reader's clock: it counts the days
     * @param int                $asleepAfterDays the days without activity after which an opportunity sleeps
     */
    public function __construct(
        public string $memberId,
        public \DateTimeImmutable $at,
        public int $asleepAfterDays = self::ASLEEP_AFTER_DAYS,
    ) {
    }
}
