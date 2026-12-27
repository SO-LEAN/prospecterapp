<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline\ViewOrganizationUpcomingExchanges;

final readonly class ViewOrganizationUpcomingExchanges
{
    public function __construct(
        public string $prospectorId,
        public string $organizationId,
        public \DateTimeImmutable $asOf,
        public ?string $after = null,
        public int $max = 20,
    ) {
    }
}
