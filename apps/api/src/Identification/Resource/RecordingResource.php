<?php

declare(strict_types=1);

namespace App\Identification\Resource;

final readonly class RecordingResource
{
    public function __construct(
        public RecordedResource $organization,
        public RecordedResource $contact,
    ) {
    }
}
