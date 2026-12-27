<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory;

final readonly class CompareWithDirectory
{
    public function __construct(
        public string $organizationId,
        public ?string $siret = null,
    ) {
    }
}
