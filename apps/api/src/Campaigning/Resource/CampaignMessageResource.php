<?php

declare(strict_types=1);

namespace App\Campaigning\Resource;

use OpenApi\Attributes as OA;

final readonly class CampaignMessageResource
{
    public function __construct(
        #[OA\Property(description: 'An e-mail\'s subject')]
        public ?string $subject,
        public string $text,
    ) {
    }
}
