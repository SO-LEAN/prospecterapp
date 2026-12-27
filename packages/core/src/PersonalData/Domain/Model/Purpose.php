<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Model;

enum Purpose: string
{
    case Membership = 'membership';
    case Prospecting = 'prospecting';
}
