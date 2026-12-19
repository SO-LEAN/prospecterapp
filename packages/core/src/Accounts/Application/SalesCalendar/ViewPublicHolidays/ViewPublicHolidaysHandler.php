<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ViewPublicHolidays;

use Prospecter\Core\Accounts\Application\Port\MyAccountRetriever;
use Prospecter\Core\Accounts\Contract\Service\ViewPublicHolidays\ViewPublicHolidays;
use Prospecter\Core\Accounts\Contract\Service\ViewPublicHolidays\ViewPublicHolidaysOutput;
use Prospecter\Core\Accounts\Contract\Service\ViewPublicHolidays\ViewPublicHolidaysService;
use Prospecter\Core\Accounts\Domain\Exception\RemovedMember;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Model\HolidayCalendar;
use Prospecter\Core\Accounts\Domain\Rule\PublicHolidays;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewPublicHolidaysHandler implements QueryHandler, ViewPublicHolidaysService
{
    public function __construct(private MyAccountRetriever $myAccountRetriever)
    {
    }

    public function __invoke(ViewPublicHolidays $query, ViewPublicHolidaysOutput $output): void
    {
        try {
            $calendar = HolidayCalendar::ofPostalCode($this->myAccountRetriever->of(new MemberId($query->memberId))->organizationPostalCode);
        } catch (UnknownMember|RemovedMember) {
            $output->present([]);

            return;
        }

        $output->present(array_keys(PublicHolidays::in($query->year, $calendar)));
    }
}
