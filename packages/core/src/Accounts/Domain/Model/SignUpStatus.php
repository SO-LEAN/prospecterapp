<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

enum SignUpStatus: string
{
    case AwaitingConfirmation = 'awaitingConfirmation';
    case AwaitingValidation = 'awaitingValidation';
    case Frozen = 'frozen';
    case Refused = 'refused';
    case Accepted = 'accepted';
}
