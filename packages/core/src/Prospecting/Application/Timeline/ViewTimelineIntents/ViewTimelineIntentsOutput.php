<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline\ViewTimelineIntents;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewTimelineIntentsOutput extends OutputPort
{
    /**
     * @param list<string> $possibleIntents among `ViewTimeline`, `LogExchange` and `PlanExchange`, none for a person who is not a contact
     */
    public function present(array $possibleIntents): void;
}
