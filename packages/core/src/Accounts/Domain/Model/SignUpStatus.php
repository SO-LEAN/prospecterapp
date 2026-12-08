<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

/**
 * Where a sign-up stands: it waits for its email's confirmation, then for its validation.
 */
enum SignUpStatus: string
{
    case AwaitingConfirmation = 'awaitingConfirmation';
    case AwaitingValidation = 'awaitingValidation';
}
