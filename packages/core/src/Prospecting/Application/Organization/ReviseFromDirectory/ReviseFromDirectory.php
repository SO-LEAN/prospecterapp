<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ReviseFromDirectory;

final readonly class ReviseFromDirectory
{
    public function __construct(
        public string $prospectorId,
        public string $id,
        public \DateTimeImmutable $executedAt,
        public ?string $corporateName = null,
        public ?string $form = null,
        public ?string $siret = null,
        public ?string $street = null,
        public ?string $postalCode = null,
        public ?string $city = null,
        public ?string $country = null,
    ) {
    }
}
