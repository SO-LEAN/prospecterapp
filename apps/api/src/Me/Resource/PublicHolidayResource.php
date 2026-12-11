<?php

declare(strict_types=1);

namespace App\Me\Resource;

use OpenApi\Attributes as OA;

/**
 * A public holiday on its day. A regional holiday applies only in Alsace-Moselle.
 */
final readonly class PublicHolidayResource
{
    public const array HOLIDAYS = ['newYearsDay', 'goodFriday', 'easterMonday', 'labourDay', 'victoryInEurope', 'ascension', 'whitMonday', 'bastilleDay', 'assumption', 'allSaints', 'armistice', 'christmas', 'saintStephensDay'];

    public function __construct(
        #[OA\Property(format: 'date', example: '2026-04-03')]
        public string $day,
        #[OA\Property(enum: self::HOLIDAYS)]
        public string $holiday,
        public bool $regional,
    ) {
    }
}
