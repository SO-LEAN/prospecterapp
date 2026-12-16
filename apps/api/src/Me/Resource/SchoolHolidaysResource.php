<?php

declare(strict_types=1);

namespace App\Me\Resource;

use OpenApi\Attributes as OA;

/**
 * A school holiday zone's holidays, as the National Education publishes them: from their first day until the day
 * school starts again, that day excluded.
 */
final readonly class SchoolHolidaysResource
{
    public function __construct(
        #[OA\Property(enum: ['allSaints', 'christmas', 'winter', 'spring', 'ascensionBridge', 'summer'])]
        public string $holidays,
        #[OA\Property(enum: ['A', 'B', 'C'])]
        public string $zone,
        #[OA\Property(format: 'date', example: '2027-02-20')]
        public string $from,
        #[OA\Property(description: 'The day school starts again', format: 'date', example: '2027-03-08')]
        public string $until,
    ) {
    }
}
