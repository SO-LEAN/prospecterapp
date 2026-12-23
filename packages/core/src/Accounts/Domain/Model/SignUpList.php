<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

enum SignUpList: string
{
    case ToConfirm = 'toConfirm';
    case ToValidate = 'toValidate';
    case Refused = 'refused';
    case Accepted = 'accepted';
}
