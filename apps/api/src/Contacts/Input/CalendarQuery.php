<?php

declare(strict_types=1);

namespace App\Contacts\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class CalendarQuery
{
    public function __construct(
        #[Assert\NotNull]
        #[OA\Property(format: 'date-time', description: 'The start of the period\'s first day, included')]
        public ?\DateTimeImmutable $from = null,
        #[Assert\NotNull]
        #[OA\Property(format: 'date-time', description: 'The start of the day after the period\'s last day, excluded. It is six weeks after `from` at most')]
        public ?\DateTimeImmutable $to = null,
        #[Assert\Timezone]
        #[OA\Property(description: 'The reader\'s time zone, by its name in the time zone database. Without it, the offset of `from` applies', example: 'Europe/Paris')]
        public ?string $timeZone = null,
    ) {
    }

    public function start(): \DateTimeImmutable
    {
        return $this->from ?? throw new \LogicException('A validated period has a start');
    }

    public function end(): \DateTimeImmutable
    {
        return $this->to ?? throw new \LogicException('A validated period has an end');
    }

    public function read(\DateTimeImmutable $moment): \DateTimeImmutable
    {
        return $moment->setTimezone(null === $this->timeZone ? $this->from?->getTimezone() ?? new \DateTimeZone('UTC') : new \DateTimeZone($this->timeZone));
    }
}
