<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Identification\IdentifyOrganizations;

final readonly class NamedAlike
{
    public function __construct(
        public string $id,
        public string $fullName,
        public ?string $city,
    ) {
    }
}
