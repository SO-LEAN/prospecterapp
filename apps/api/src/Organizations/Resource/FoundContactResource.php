<?php

declare(strict_types=1);

namespace App\Organizations\Resource;

final readonly class FoundContactResource
{
    public function __construct(
        public string $id,
        public ?string $firstName,
        public ?string $lastName,
    ) {
    }
}
