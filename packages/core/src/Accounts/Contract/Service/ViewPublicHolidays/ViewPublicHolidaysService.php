<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ViewPublicHolidays;

/** It refuses nothing: a member Accounts does not know has no public holiday (ADR 0045, 0089, 0248). */
interface ViewPublicHolidaysService
{
    public function __invoke(ViewPublicHolidays $query, ViewPublicHolidaysOutput $output): void;
}
