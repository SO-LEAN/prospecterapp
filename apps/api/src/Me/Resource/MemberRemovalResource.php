<?php

declare(strict_types=1);

namespace App\Me\Resource;

use OpenApi\Attributes as OA;

/**
 * What a member of my team still has in progress, as Prospecting counts it. I read it before removing them: nothing
 * is cancelled for them (ADR 0075).
 */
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
