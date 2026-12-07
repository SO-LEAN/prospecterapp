<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;

/**
 * How a value the company directory gives differs from the one an organization records. A value that differs only in
 * case, accents, spacing or punctuation counts as the same, up to case.
 */
enum Difference: string
{
    case None = 'none';
    case CaseOnly = 'caseOnly';
    case ToAdd = 'toAdd';
    case ToReplace = 'toReplace';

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
