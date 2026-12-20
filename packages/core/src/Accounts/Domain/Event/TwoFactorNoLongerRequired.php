<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

/**
 * An administrator let the account's members sign in with their password alone again.
 */
final readonly class TwoFactorNoLongerRequired extends AccountEvent
{
}
