<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

/**
 * The public holidays that apply to an account, by its region. Alsace-Moselle keeps two holidays that the rest of
 * France does not have.
 */
enum HolidayCalendar: string
{
    case National = 'national';
    case AlsaceMoselle = 'alsaceMoselle';

    /** Moselle, Bas-Rhin and Haut-Rhin, by the first two digits of their postal codes. */
    private const array ALSACE_MOSELLE_DEPARTMENTS = ['57', '67', '68'];

    public static function ofPostalCode(?string $postalCode): self
    {
        return in_array(substr((string) $postalCode, 0, 2), self::ALSACE_MOSELLE_DEPARTMENTS, true) ? self::AlsaceMoselle : self::National;
    }

    /**
     * Whether the region's members are off on a public holiday: every region observes the national ones.
     */
    public function observes(PublicHoliday $holiday): bool
    {
        return self::AlsaceMoselle === $this || !$holiday->isRegional();
    }
}
