<?php

declare(strict_types=1);

namespace App\Exchanges\Resource;

use OpenApi\Attributes as OA;

final readonly class AttachmentDownloadResource
{
    public function __construct(
        public string $name,
        #[OA\Property(description: 'Signed for one minute. Open it at once and never keep it')]
        public string $url,
    ) {
    }
}
