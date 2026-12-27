<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ProposeMeetingPlaceOutput extends OutputPort
{
    public function present(ContactMeetingPlace $place): void;
}
