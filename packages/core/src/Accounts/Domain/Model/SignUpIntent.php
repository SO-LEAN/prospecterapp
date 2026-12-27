<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

enum SignUpIntent
{
    case Accept;
    case Attach;
    case Refuse;
    case Freeze;
    case SignUpAgain;
}
