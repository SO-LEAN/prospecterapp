<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments;

final readonly class SearchEstablishments
{
    public function __construct(
        public string $organizationId,
    ) {
    }
}
