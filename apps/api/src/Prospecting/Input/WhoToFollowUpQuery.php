<?php

declare(strict_types=1);

namespace App\Prospecting\Input;

use OpenApi\Attributes as OA;
use Prospecter\Core\Prospecting\Application\Organization\ConsultWhoToFollowUp\ConsultWhoToFollowUp;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The reader's clock, on which the quiet days are counted, and after how many quiet days an organization is to follow
 * up.
 */
final readonly class WhoToFollowUpQuery
{
    public function __construct(
        #[Assert\Timezone]
        #[OA\Property(description: 'The reader\'s time zone, by its name in the time zone database. Without it, UTC applies', example: 'Europe/Paris')]
        public ?string $timeZone = null,
        #[Assert\Positive]
        #[OA\Property(description: 'The days without an exchange held after which an organization without a next step is to follow up', minimum: 1)]
        public int $quietForDays = ConsultWhoToFollowUp::QUIET_FOR_DAYS,
    ) {
    }

    /**
     * Gives the moment on the reader's clock.
     */
    public function read(\DateTimeImmutable $moment): \DateTimeImmutable
    {
        return $moment->setTimezone(new \DateTimeZone($this->timeZone ?? 'UTC'));
    }

    /**
     * The query string that the answer's links keep: what the reader asked for, the defaults left out.
     *
     * @return array<string, string>
     */
    public function asked(): array
    {
        return array_filter(['timeZone' => $this->timeZone, 'quietForDays' => ConsultWhoToFollowUp::QUIET_FOR_DAYS === $this->quietForDays ? null : (string) $this->quietForDays], static fn (?string $value): bool => null !== $value);
    }
}
