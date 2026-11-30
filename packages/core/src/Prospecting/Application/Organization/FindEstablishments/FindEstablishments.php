<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\FindEstablishments;

/**
 * Finds the public directory's establishments named like the organization a member is about to prospect, so that its
 * corporate name, its address and its SIRET fill themselves.
 */
final readonly class FindEstablishments
{
    public function __construct(
        public string $name,
    ) {
    }
}
