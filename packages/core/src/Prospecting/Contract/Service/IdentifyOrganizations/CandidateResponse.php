<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations;

final readonly class CandidateResponse
{
    public function __construct(
        public string $id,
        public string $name,
    ) {
    }
}
