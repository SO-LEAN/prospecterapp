<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewOverlappingExchanges;

use Prospecter\Core\Prospecting\Application\Port\OverlappingExchangesRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Model\Slot;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewOverlappingExchangesHandler implements QueryHandler
{
    public function __construct(
        private OverlappingExchangesRetriever $overlappingExchangesRetriever,
        private Prospectors $prospectors,
    ) {
    }

    public function __invoke(ViewOverlappingExchanges $query, ViewOverlappingExchangesOutput $output): void
    {
        $holder = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));

        $output->present($this->overlappingExchangesRetriever->near($holder, new Slot($query->startsAt, Duration::inMinutes($query->durationInMinutes))));
    }
}
