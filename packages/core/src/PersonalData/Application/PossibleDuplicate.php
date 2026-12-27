<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application;

final readonly class PossibleDuplicate
{
    public function __construct(
        public string $id,
        public ?string $firstName,
        public ?string $lastName,
    ) {
    }
}
