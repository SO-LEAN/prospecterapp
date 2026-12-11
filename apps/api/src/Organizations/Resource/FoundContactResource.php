<?php

declare(strict_types=1);

namespace App\Organizations\Resource;

/** A contact of an organization whose name a search found, as PersonalData lets the member read it. */
final readonly class FoundContactResource
{
    public function __construct(
        public string $id,
        public ?string $firstName,
        public ?string $lastName,
    ) {
    }
}
