<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;

final class RecipientAlreadyProcessed extends NotPossibleInItsState
{
    public static function once(): self
    {
        return self::because('This recipient has already been processed');
    }
}
