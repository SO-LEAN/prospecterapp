<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ConsultPublicHolidays;

interface ConsultPublicHolidaysOutput
{
    /**
     * @param list<string> $days the year's public holidays, a weekend one included, YYYY-MM-DD, in the order of the days
     */
    public function present(array $days): void;
}
