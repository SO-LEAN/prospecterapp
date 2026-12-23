<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Event;

/**
 * A contact to attach is no longer to attach, because a member erased their person in PersonalData. The member who
 * erased them is the event's author.
 */
final readonly class ContactToAttachForgotten extends ContactToAttachEvent
{
}
