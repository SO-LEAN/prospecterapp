<?php

declare(strict_types=1);

namespace App\Connectors\Resource;

use OpenApi\Attributes as OA;

final readonly class GmailNotificationsResource
{
    public function __construct(
        #[OA\Property(description: 'The topic\'s full name: projects/<project>/topics/<topic>')]
        public string $topic,
        #[OA\Property(format: 'email')]
        public string $pushAccount,
    ) {
    }
}
