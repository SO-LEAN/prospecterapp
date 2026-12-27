<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;

final class StartedCampaignNotDiscarded extends NotPossibleInItsState
{
    public static function stoppedInstead(): self
    {
        return self::because('A started campaign can be stopped, not deleted');
    }
}
