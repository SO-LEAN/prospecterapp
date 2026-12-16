<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ConsultPublicHolidays;

/**
 * The service that Accounts offers the other contexts (ADR 0045, 0089, 0248). The account's postal code says which
 * public holidays apply. It asks about a member Accounts knows.
 */
interface ConsultPublicHolidaysService
{
    public function __invoke(ConsultPublicHolidays $query, ConsultPublicHolidaysOutput $output): void;
}
