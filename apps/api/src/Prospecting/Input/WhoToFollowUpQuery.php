<?php

declare(strict_types=1);

namespace App\Prospecting\Input;

use OpenApi\Attributes as OA;
use Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp\ViewWhoToFollowUp;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class WhoToFollowUpQuery
{
    public function __construct(
        #[Assert\Timezone]
        #[OA\Property(description: 'The reader\'s time zone, by its name in the time zone database. Without it, UTC applies', example: 'Europe/Paris')]
        public ?string $timeZone = null,
        #[Assert\Positive]
        #[OA\Property(description: 'The days without an exchange held after which an organization without a next step is to follow up', minimum: 1)]
        public int $quietForDays = ViewWhoToFollowUp::QUIET_FOR_DAYS,
    ) {
    }

    public function read(\DateTimeImmutable $moment): \DateTimeImmutable
    {
        return $moment->setTimezone(new \DateTimeZone($this->timeZone ?? 'UTC'));
    }

    /**
     * @return array<string, string> without the defaults
     */
    public function asked(): array
    {
        return array_filter(['timeZone' => $this->timeZone, 'quietForDays' => ViewWhoToFollowUp::QUIET_FOR_DAYS === $this->quietForDays ? null : (string) $this->quietForDays], static fn (?string $value): bool => null !== $value);
    }
}
