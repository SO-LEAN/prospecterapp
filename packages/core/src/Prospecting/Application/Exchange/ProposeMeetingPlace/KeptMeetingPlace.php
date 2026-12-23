<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace;

/**
 * Keeps the answer as it is, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptMeetingPlace implements ProposeMeetingPlaceOutput
{
    public private(set) ?ContactMeetingPlace $place = null;

    public function present(ContactMeetingPlace $place): void
    {
        $this->place = $place;
    }
}
