<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Exception;

/**
 * Writing would erase another command's change without its author knowing (ADR 0181).
 */
final class ChangedMeanwhile extends NotPossibleInItsState
{
    public static function sinceRead(\Throwable $detectedBy): self
    {
        return self::because('Someone else changed this since it was read', previous: $detectedBy);
    }
}
