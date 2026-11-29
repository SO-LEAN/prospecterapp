<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Event;

/**
 * A contact to attach was erased, because nobody attached them in the 30 days after their last meeting. What was kept
 * for them goes too (ADR 0146). Their holder is the event's author.
 */
final readonly class UnattachedContactErased extends ContactToAttachEvent
{
}
