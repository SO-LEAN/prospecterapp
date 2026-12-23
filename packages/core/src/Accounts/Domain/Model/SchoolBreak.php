<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

enum SchoolBreak: string
{
    case AllSaints = 'allSaints';
    case Christmas = 'christmas';
    case Winter = 'winter';
    case Spring = 'spring';
    case AscensionBridge = 'ascensionBridge';
    case Summer = 'summer';
}
