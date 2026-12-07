<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;

/**
 * How a value the company directory gives differs from the one an organization records. A value that differs only by
 * its case, its accents, its spaces or its punctuation is the same to the case.
 */
enum Difference
{
    case None;
    case CaseOnly;
    case ToAdd;
    case ToReplace;

    #[\NoDiscard]
    public static function between(?string $recorded, string $inDirectory): self
    {
        return match (true) {
            null === $recorded => self::ToAdd,
            $recorded === $inDirectory => self::None,
            SearchKey::of($recorded) == SearchKey::of($inDirectory) => self::CaseOnly,
            default => self::ToReplace,
        };
    }
}
