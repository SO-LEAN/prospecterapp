<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ConsultPublicHolidays;

use Prospecter\Core\Accounts\Application\Port\MyAccountRetriever;
use Prospecter\Core\Accounts\Contract\Service\ConsultPublicHolidays\ConsultPublicHolidays;
use Prospecter\Core\Accounts\Contract\Service\ConsultPublicHolidays\ConsultPublicHolidaysOutput;
use Prospecter\Core\Accounts\Contract\Service\ConsultPublicHolidays\ConsultPublicHolidaysService;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Model\HolidayCalendar;
use Prospecter\Core\Accounts\Domain\Rule\PublicHolidays;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ConsultPublicHolidaysHandler implements QueryHandler, ConsultPublicHolidaysService
{
    public function __construct(private MyAccountRetriever $myAccountRetriever)
    {
    }

    public function __invoke(ConsultPublicHolidays $query, ConsultPublicHolidaysOutput $output): void
    {
        try {
            $calendar = HolidayCalendar::ofPostalCode($this->myAccountRetriever->of(new MemberId($query->memberId))->organizationPostalCode);
        } catch (UnknownMember) {
            $output->present([]);

            return;
        }

        $output->present(array_keys(PublicHolidays::in($query->year, $calendar)));
    }
}
