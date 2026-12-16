<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/**
 * The orders in which a member lists their organizations.
 */
enum OrganizationOrder: string
{
    case Newest = 'newest';
    case LastExchangeAscending = 'lastExchangeAscending';
    case LastExchangeDescending = 'lastExchangeDescending';
    case Warmest = 'warmest';
    case Coldest = 'coldest';
}
