<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

use Prospecter\Core\Prospecting\Domain\Model\TimelineIntent;

final class TimelinePossibilities
{
    /**
     * @return list<TimelineIntent>
     */
    #[\NoDiscard]
    public static function given(bool $toAttachByAnother): array
    {
        return $toAttachByAnother ? [TimelineIntent::ViewTimeline] : TimelineIntent::cases();
    }
}
