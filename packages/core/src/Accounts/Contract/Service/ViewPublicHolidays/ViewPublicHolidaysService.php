<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ViewPublicHolidays;

/**
 * The service that Accounts offers the other contexts (ADR 0045, 0089, 0248). The account's postal code says which
 * public holidays apply. It refuses nothing: a member Accounts does not know has none.
 */
interface ViewPublicHolidaysService
{
    public function __invoke(ViewPublicHolidays $query, ViewPublicHolidaysOutput $output): void;
}
