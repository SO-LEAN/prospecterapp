<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Rule;

use Prospecter\Core\Reporting\Domain\Model\Fact;
use Prospecter\Core\Reporting\Domain\Model\FiguresChange;

final class FiguresDelta
{
    #[\NoDiscard]
    public static function between(?Fact $known, Fact $received): FiguresChange
    {
        return $received->contribution()->minus($known?->contribution() ?? FiguresChange::none());
    }
}
