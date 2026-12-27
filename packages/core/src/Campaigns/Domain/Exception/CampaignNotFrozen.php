<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;

final class CampaignNotFrozen extends NotPossibleInItsState
{
    public static function toStart(): self
    {
        return self::because('Only a frozen campaign can start');
    }
}
