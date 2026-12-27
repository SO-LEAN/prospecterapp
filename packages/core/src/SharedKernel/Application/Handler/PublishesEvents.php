<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Handler;

use Prospecter\Core\SharedKernel\Domain\Event\ReleasesEvents;

trait PublishesEvents
{
    private function publishWhatHappenedTo(ReleasesEvents ...$aggregates): void
    {
        foreach ($aggregates as $aggregate) {
            $this->events->publish(...$aggregate->releaseEvents());
        }
    }
}
