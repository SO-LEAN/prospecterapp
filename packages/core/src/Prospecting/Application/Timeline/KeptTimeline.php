<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Timeline;

final class KeptTimeline implements TimelineOutput
{
    public private(set) Timeline $timeline;

    public function present(Timeline $timeline): void
    {
        $this->timeline = $timeline;
    }
}
