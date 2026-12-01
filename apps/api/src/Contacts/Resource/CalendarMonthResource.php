<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use OpenApi\Attributes as OA;
use Prospecter\Core\Prospecting\Application\Agenda\ConsultCalendar\MonthInCalendar;

/**
 * The month a calendar period holds whole, summed up on the reader's clock.
 */
final readonly class CalendarMonthResource
{
    public function __construct(
        #[OA\Property(description: 'The month, on the reader\'s clock', example: '2026-11')]
        public string $month,
        #[OA\Property(description: 'The exchanges the member holds in the month, whatever their status but cancelled')]
        public int $exchanges,
        #[OA\Property(description: 'Those of them still to come on the reader\'s clock')]
        public int $upcoming,
    ) {
    }

    public static function of(MonthInCalendar $month): self
    {
        return new self($month->month, $month->exchanges, $month->upcoming);
    }
}
