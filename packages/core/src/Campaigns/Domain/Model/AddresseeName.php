<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

final readonly class AddresseeName
{
    public function __construct(
        public ?string $firstName,
        public ?string $lastName,
        public string $title,
        public ?string $jobTitle,
    ) {
    }
}
