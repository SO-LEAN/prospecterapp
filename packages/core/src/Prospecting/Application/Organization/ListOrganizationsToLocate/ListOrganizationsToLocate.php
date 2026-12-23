<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ListOrganizationsToLocate;

final readonly class ListOrganizationsToLocate
{
    public function __construct(
        public string $prospectorId,
        public ?string $after = null,
        public int $max = 20,
    ) {
    }
}
