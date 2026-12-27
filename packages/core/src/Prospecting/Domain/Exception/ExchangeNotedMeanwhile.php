<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;

final class ExchangeNotedMeanwhile extends NotPossibleInItsState
{
    public static function byAnother(?\Throwable $detectedBy = null): self
    {
        return self::because('This exchange was logged in the meantime', previous: $detectedBy);
    }
}
