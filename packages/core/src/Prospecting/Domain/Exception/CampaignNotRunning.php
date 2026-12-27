<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;

final class CampaignNotRunning extends NotPossibleInItsState
{
    public static function toRun(): self
    {
        return self::because('Only a started campaign can be run');
    }
}
