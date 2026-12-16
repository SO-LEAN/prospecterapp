<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

/**
 * Where a sign-up stands: it waits for its email's confirmation, then for its validation. A super administrator then
 * accepts it, attaches it to an existing account, refuses it or freezes it.
 */
enum SignUpStatus: string
{
    case AwaitingConfirmation = 'awaitingConfirmation';
    case AwaitingValidation = 'awaitingValidation';
    case Frozen = 'frozen';
    case Refused = 'refused';
    case Accepted = 'accepted';
}
