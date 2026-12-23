<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace;

final class KeptMeetingPlace implements ProposeMeetingPlaceOutput
{
    public private(set) ?ContactMeetingPlace $place = null;

    public function present(ContactMeetingPlace $place): void
    {
        $this->place = $place;
    }
}
