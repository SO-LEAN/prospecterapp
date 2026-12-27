<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Identification;

final readonly class Candidate
{
    public function __construct(
        public string $id,
        public string $name,
    ) {
    }
}
