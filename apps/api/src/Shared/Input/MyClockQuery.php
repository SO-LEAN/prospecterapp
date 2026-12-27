<?php

declare(strict_types=1);

namespace App\Shared\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * ADR 0134.
 */
final readonly class MyClockQuery
{
    public function __construct(
        #[Assert\Timezone]
        #[OA\Property(description: 'The reader\'s time zone, by its name in the time zone database. UTC by default.', example: 'Europe/Paris')]
        public ?string $timeZone = null,
    ) {
    }
}
