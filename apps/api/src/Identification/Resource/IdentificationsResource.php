<?php

declare(strict_types=1);

namespace App\Identification\Resource;

final readonly class IdentificationsResource
{
    /**
     * @param list<IdentificationResource> $persons       in the order given
     * @param list<IdentificationResource> $organizations in the order given
     */
    public function __construct(
        public array $persons,
        public array $organizations,
    ) {
    }
}
