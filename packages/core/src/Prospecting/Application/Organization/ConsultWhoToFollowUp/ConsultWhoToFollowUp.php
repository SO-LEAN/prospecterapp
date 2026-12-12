<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ConsultWhoToFollowUp;

use Prospecter\Core\Prospecting\Domain\Rule\ToFollowUp;

/**
 * Reads which of the account's organizations the prospector should follow up. The prospector gives the moment of
 * reading on their own clock. An organization is to follow up when it has had no next step and no exchange held for
 * the given number of days, or when a call planned with it has passed and nobody logged it.
 */
final readonly class ConsultWhoToFollowUp
{
    public const int QUIET_FOR_DAYS = ToFollowUp::QUIET_FOR_DAYS;

    public function __construct(
        public string $prospectorId,
        public \DateTimeImmutable $at,
        public int $quietForDays = self::QUIET_FOR_DAYS,
    ) {
    }
}
