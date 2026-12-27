<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline\ViewTimelineIntents;

final readonly class ViewTimelineIntents
{
    public function __construct(
        public string $prospectorId,
        public string $personId,
    ) {
    }
}
