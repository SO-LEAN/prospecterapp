<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ListOrganizationsToLocate;

/**
 * The organizations a prospector's account prospects that the map cannot place, so that their addresses get completed.
 */
final readonly class ListOrganizationsToLocate
{
    public function __construct(
        public string $prospectorId,
        public ?string $after = null,
        public int $max = 20,
    ) {
    }
}
