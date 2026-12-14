<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

/**
 * A super administrator refused the sign-up. No account opens, and the person may sign up again.
 */
final readonly class SignUpRefused extends SignUpEvent
{
}
