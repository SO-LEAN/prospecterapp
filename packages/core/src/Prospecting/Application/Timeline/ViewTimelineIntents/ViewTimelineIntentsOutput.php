<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline\ViewTimelineIntents;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewTimelineIntentsOutput extends OutputPort
{
    public function present(TimelineIntentsResponse $intents): void;
}
