<?php

declare(strict_types=1);

namespace App\Identification\Resource;

final readonly class CandidateResource
{
    public function __construct(
        public string $id,
        public string $name,
    ) {
    }
}
