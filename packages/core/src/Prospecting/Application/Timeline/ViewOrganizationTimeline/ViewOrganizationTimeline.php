<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline\ViewOrganizationTimeline;

final readonly class ViewOrganizationTimeline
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
