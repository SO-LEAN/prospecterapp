<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

/**
 * A super administrator froze the sign-up. No account opens, and the sign-up may still be accepted or refused later.
 */
final readonly class SignUpFrozen extends SignUpEvent
{
}
