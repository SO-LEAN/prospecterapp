<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

enum TeamIntent
{
    case RegisterAMember;
    case ChangeAMembersRoles;
    case RemoveAMember;
    case ResetASecondFactor;
}
