<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

use Prospecter\Core\Sales\Domain\Exception\InvalidDailyRate;
use Prospecter\Core\Sales\Domain\Exception\InvalidDuration;

/**
 * What an opportunity would engage: a daily rate in euro cents, a start date and a duration in days, each optional.
 */
final readonly class Engagement
{
    private function __construct(
        public ?int $dailyRate,
        public ?\DateTimeImmutable $startsOn,
        public ?int $days,
    ) {
    }

    /**
     * @param int|null $dailyRate in euro cents
     *
     * @throws InvalidDailyRate
     * @throws InvalidDuration
     */
    public static function of(?int $dailyRate, ?\DateTimeImmutable $startsOn, ?int $days): self
    {
        return match (true) {
            null !== $dailyRate && $dailyRate < 1 => throw InvalidDailyRate::because('A daily rate is at least one cent', 'dailyRate'),
            null !== $days && $days < 1 => throw InvalidDuration::because('A duration is at least one day', 'days'),
            default => new self($dailyRate, $startsOn, $days),
        };
    }

    /**
     * In euro cents.
     */
    #[\NoDiscard]
    public function estimatedAmount(): ?int
    {
        return null === $this->dailyRate || null === $this->days ? null : $this->dailyRate * $this->days;
    }
}
