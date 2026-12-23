<?php

declare(strict_types=1);

namespace App\Connectors\Resource;

use OpenApi\Attributes as OA;

final readonly class SyncResource
{
    public function __construct(
        #[OA\Property(enum: ['google'])]
        public string $provider,
        #[OA\Property(enum: ['pending', 'synced', 'failed'])]
        public string $state,
        #[OA\Property(description: 'Since when the push has this state. None for an exchange never pushed')]
        public ?\DateTimeImmutable $at = null,
        #[OA\Property(description: 'Why: the provider refused the push (`calendarRefusedThePush`), or my connection is to reconnect (`toReconnect`)', enum: ['calendarRefusedThePush', 'toReconnect'])]
        public ?string $reason = null,
    ) {
    }
}
