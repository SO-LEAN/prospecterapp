<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

/**
 * An administrator required every member of the account to sign in with a second factor.
 */
final readonly class TwoFactorRequired extends AccountEvent
{
}
