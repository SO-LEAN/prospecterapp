<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline\ViewTimelineIntents;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewTimelineIntentsOutput extends OutputPort
{
    /**
     * @param list<string> $possibleIntents the names of what the timeline offers, none for a person who is not a contact: ViewTimeline, LogExchange, PlanExchange
     */
    public function present(array $possibleIntents): void;
}
