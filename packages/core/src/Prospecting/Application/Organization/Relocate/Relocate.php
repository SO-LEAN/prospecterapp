<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\Relocate;

final readonly class Relocate
{
    public function __construct(
        public string $prospectorId,
        public string $id,
        public ?string $street,
        public ?string $postalCode,
        public ?string $city,
        public ?string $country,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
