<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

/**
 * The list a sign-up stands in: its email to confirm, its validation awaited (frozen ones included), refused, or
 * accepted.
 */
enum SignUpList: string
{
    case ToConfirm = 'toConfirm';
    case ToValidate = 'toValidate';
    case Refused = 'refused';
    case Accepted = 'accepted';
}
