<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;

/**
 * The sign-up's status does not offer the intent: a sign-up is accepted, attached, refused or frozen only once its
 * email is confirmed and until it is decided, and signed up again only once refused.
 */
final class SignUpIntentNotOffered extends NotPossibleInItsState
{
}
