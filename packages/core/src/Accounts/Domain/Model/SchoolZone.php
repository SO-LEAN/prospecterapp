<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

/**
 * A school holiday zone of mainland France: a group of académies that share their winter and spring holidays.
 */
enum SchoolZone: string
{
    case A = 'a';
    case B = 'b';
    case C = 'c';
}
