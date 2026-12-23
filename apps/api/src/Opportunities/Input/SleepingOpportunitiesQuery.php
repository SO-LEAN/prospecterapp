<?php

declare(strict_types=1);

namespace App\Opportunities\Input;

use OpenApi\Attributes as OA;
use Prospecter\Core\Sales\Application\Opportunity\ViewSleepingOpportunities\ViewSleepingOpportunities;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class SleepingOpportunitiesQuery
{
    public function __construct(
        #[Assert\Timezone]
        #[OA\Property(description: 'The reader\'s time zone, by its name in the time zone database. Without it, UTC applies', example: 'Europe/Paris')]
        public ?string $timeZone = null,
        #[OA\Property(format: 'date-time', description: 'The moment of the reading. Now by default')]
        public ?\DateTimeImmutable $at = null,
        #[Assert\Positive]
        #[OA\Property(description: 'The days without activity after which an open opportunity sleeps', minimum: 1)]
        public int $asleepAfterDays = ViewSleepingOpportunities::ASLEEP_AFTER_DAYS,
    ) {
    }

    public function read(\DateTimeImmutable $now): \DateTimeImmutable
    {
        return ($this->at ?? $now)->setTimezone(new \DateTimeZone($this->timeZone ?? 'UTC'));
    }

    /**
     * @return array<string, string>
     */
    public function asked(): array
    {
        return array_filter([
            'timeZone' => $this->timeZone,
            'at' => $this->at?->format(\DATE_ATOM),
            'asleepAfterDays' => ViewSleepingOpportunities::ASLEEP_AFTER_DAYS === $this->asleepAfterDays ? null : (string) $this->asleepAfterDays,
        ], static fn (?string $value): bool => null !== $value);
    }
}
