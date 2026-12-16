<?php

declare(strict_types=1);

namespace App\Opportunities\Input;

use OpenApi\Attributes as OA;
use Prospecter\Core\Sales\Application\Opportunity\ConsultSleepingOpportunities\ConsultSleepingOpportunities;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The reader's clock, the moment of the reading, and after how many days without activity an opportunity sleeps.
 */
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
        public int $asleepAfterDays = ConsultSleepingOpportunities::ASLEEP_AFTER_DAYS,
    ) {
    }

    /**
     * Gives the moment of the reading on the reader's clock: the one asked, or now.
     */
    public function read(\DateTimeImmutable $now): \DateTimeImmutable
    {
        return ($this->at ?? $now)->setTimezone(new \DateTimeZone($this->timeZone ?? 'UTC'));
    }

    /**
     * The query string that the answer's links keep: what the reader asked for, the defaults left out.
     *
     * @return array<string, string>
     */
    public function asked(): array
    {
        return array_filter([
            'timeZone' => $this->timeZone,
            'at' => $this->at?->format(\DATE_ATOM),
            'asleepAfterDays' => ConsultSleepingOpportunities::ASLEEP_AFTER_DAYS === $this->asleepAfterDays ? null : (string) $this->asleepAfterDays,
        ], static fn (?string $value): bool => null !== $value);
    }
}
