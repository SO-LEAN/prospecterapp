<?php

declare(strict_types=1);

namespace App\Prospecting\Resource;

final readonly class EstablishmentsResource
{
    /**
     * @param list<EstablishmentResource> $establishments those in the organization's municipality first
     */
    public function __construct(
        public array $establishments,
    ) {
    }
}
