<?php

declare(strict_types=1);

namespace App\Me\Resource;

use OpenApi\Attributes as OA;

final readonly class MemberRemovalResource
{
    public function __construct(
        #[OA\Property(description: 'The exchanges they still have planned from now on, booked appointments included')]
        public int $upcomingExchanges,
        #[OA\Property(description: 'The to-dos they have not done yet')]
        public int $openToDos,
    ) {
    }
}
