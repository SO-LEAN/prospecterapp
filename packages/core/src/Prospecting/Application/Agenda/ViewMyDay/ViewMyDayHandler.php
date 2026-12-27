<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewMyDay;

use Prospecter\Core\Prospecting\Application\Port\MyDayRetriever;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewMyDayHandler implements QueryHandler
{
    public function __construct(
        private MyDayRetriever $myDayRetriever,
        private Prospectors $prospectors,
    ) {
    }

    public function __invoke(ViewMyDay $query, ViewMyDayOutput $output): void
    {
        $holder = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));

        $output->present($this->myDayRetriever->of($holder, new CalendarPeriod($query->from, $query->until), $query->at));
    }
}
