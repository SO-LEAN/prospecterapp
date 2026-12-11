<?php

declare(strict_types=1);

namespace App\Me\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The period of a sales calendar: a year, or one of its months.
 */
final readonly class SalesCalendarQuery
{
    public function __construct(
        #[Assert\NotNull]
        #[Assert\Range(min: 2000, max: 2100)]
        #[OA\Property(description: 'The year', example: 2026)]
        public ?int $year = null,
        #[Assert\Range(min: 1, max: 12)]
        #[OA\Property(description: 'The month, from 1 to 12. Without it, the whole year', example: 4)]
        public ?int $month = null,
    ) {
    }

    public function year(): int
    {
        return $this->year ?? throw new \LogicException('A validated period has a year');
    }
}
