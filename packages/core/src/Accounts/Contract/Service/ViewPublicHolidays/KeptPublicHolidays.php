<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ViewPublicHolidays;

final class KeptPublicHolidays implements ViewPublicHolidaysOutput
{
    /**
     * @var list<string>
     */
    public private(set) array $days;

    /**
     * @param list<string> $days
     */
    public function present(array $days): void
    {
        $this->days = $days;
    }
}
