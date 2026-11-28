<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Event;

/**
 * A member's profile was collected, empty, when the account opened or when an administrator registered them. The
 * member who opened the account, or that administrator, did it.
 */
final readonly class ProfileCollected extends PersonEvent
{
}
