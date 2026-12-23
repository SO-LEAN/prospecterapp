<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewSleepingOpportunities;

use Prospecter\Core\Sales\Domain\Rule\Asleep;

final readonly class ViewSleepingOpportunities
{
    public const int ASLEEP_AFTER_DAYS = Asleep::AFTER_DAYS;

    /**
     * @param \DateTimeImmutable $at on the reader's clock
     */
    public function __construct(
        public string $memberId,
        public \DateTimeImmutable $at,
        public int $asleepAfterDays = self::ASLEEP_AFTER_DAYS,
    ) {
    }
}
