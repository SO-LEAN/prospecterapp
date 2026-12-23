<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp;

use Prospecter\Core\Prospecting\Domain\Rule\ToFollowUp;

final readonly class ViewWhoToFollowUp
{
    public const int QUIET_FOR_DAYS = ToFollowUp::QUIET_FOR_DAYS;

    /**
     * @param \DateTimeImmutable $at on the reader's clock
     */
    public function __construct(
        public string $prospectorId,
        public \DateTimeImmutable $at,
        public int $quietForDays = self::QUIET_FOR_DAYS,
    ) {
    }
}
