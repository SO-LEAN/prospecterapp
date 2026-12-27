<?php

declare(strict_types=1);

namespace App\Me\Resource;

use OpenApi\Attributes as OA;

final readonly class LikelyBridgeResource
{
    public function __construct(
        #[OA\Property(format: 'date', example: '2026-05-15')]
        public string $day,
        #[OA\Property(enum: PublicHolidayResource::HOLIDAYS)]
        public string $holiday,
    ) {
    }
}
