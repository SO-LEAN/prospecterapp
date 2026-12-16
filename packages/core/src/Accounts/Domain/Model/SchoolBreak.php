<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

/**
 * The school holidays of a school year, by the name the National Education gives them.
 */
enum SchoolBreak: string
{
    case AllSaints = 'allSaints';
    case Christmas = 'christmas';
    case Winter = 'winter';
    case Spring = 'spring';
    case AscensionBridge = 'ascensionBridge';
    case Summer = 'summer';
}
