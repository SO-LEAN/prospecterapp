<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace;

final readonly class ProposeMeetingPlace
{
    public function __construct(
        public string $prospectorId,
        public string $personId,
    ) {
    }
}
