<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

enum HolidayCalendar: string
{
    case National = 'national';
    case AlsaceMoselle = 'alsaceMoselle';

    private const array ALSACE_MOSELLE_DEPARTMENTS = ['57', '67', '68'];

    public static function ofPostalCode(?string $postalCode): self
    {
        return in_array(substr((string) $postalCode, 0, 2), self::ALSACE_MOSELLE_DEPARTMENTS, true) ? self::AlsaceMoselle : self::National;
    }

    public function observes(PublicHoliday $holiday): bool
    {
        return self::AlsaceMoselle === $this || !$holiday->isRegional();
    }
}
