<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

use Prospecter\Core\Prospecting\Domain\Model\TimelineIntent;

/**
 * What a contact's timeline offers a prospector. A contact who waits for another member to attach them is only read,
 * because only their holder meets them (ADR 0146).
 */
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
