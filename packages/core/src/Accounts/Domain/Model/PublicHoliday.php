<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

enum PublicHoliday: string
{
    case NewYearsDay = 'newYearsDay';
    case GoodFriday = 'goodFriday';
    case EasterMonday = 'easterMonday';
    case LabourDay = 'labourDay';
    case VictoryInEurope = 'victoryInEurope';
    case Ascension = 'ascension';
    case WhitMonday = 'whitMonday';
    case BastilleDay = 'bastilleDay';
    case Assumption = 'assumption';
    case AllSaints = 'allSaints';
    case Armistice = 'armistice';
    case Christmas = 'christmas';
    case SaintStephensDay = 'saintStephensDay';

    public function isRegional(): bool
    {
        return in_array($this, [self::GoodFriday, self::SaintStephensDay], true);
    }
}
