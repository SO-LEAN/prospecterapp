<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline\ViewExchangesToRedact;

final readonly class ViewExchangesToRedact
{
    public function __construct(
        public string $prospectorId,
        public string $organizationId,
        public ?string $after = null,
        public int $max = 20,
    ) {
    }
}
