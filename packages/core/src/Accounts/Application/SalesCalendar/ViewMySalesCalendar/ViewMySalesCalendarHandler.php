<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SalesCalendar\ViewMySalesCalendar;

use Prospecter\Core\Accounts\Application\Port\MySalesCalendarRetriever;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewMySalesCalendarHandler implements QueryHandler
{
    public function __construct(private MySalesCalendarRetriever $mySalesCalendarRetriever)
    {
    }

    public function __invoke(ViewMySalesCalendar $query, ViewMySalesCalendarOutput $output): void
    {
        $output->present($this->mySalesCalendarRetriever->of(new MemberId($query->memberId)));
    }
}
