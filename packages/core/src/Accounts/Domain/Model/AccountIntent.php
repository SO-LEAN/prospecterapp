<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

enum AccountIntent
{
    case ReviseLegalIdentity;
    case ChangeLogo;
    case RemoveLogo;
    case Relocate;
    case RequireTwoFactor;
    case StopRequiringTwoFactor;
}
