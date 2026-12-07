<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory;

/**
 * Compares an organization, field by field, with an establishment of the company directory: the one with the given
 * SIRET, or else the one with the organization's SIRET. It tells what taking each field from the directory would
 * change.
 */
final readonly class CompareWithDirectory
{
    public function __construct(
        public string $organizationId,
        public ?string $siret = null,
    ) {
    }
}
