<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline\ViewTimelineIntents;

final class KeptTimelineIntents implements ViewTimelineIntentsOutput
{
    /**
     * @var list<string>
     */
    public private(set) array $possibleIntents = [];

    public function present(array $possibleIntents): void
    {
        $this->possibleIntents = $possibleIntents;
    }
}
