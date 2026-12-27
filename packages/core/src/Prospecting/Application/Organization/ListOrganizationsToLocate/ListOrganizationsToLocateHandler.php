<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ListOrganizationsToLocate;

use Prospecter\Core\Prospecting\Application\Port\OrganizationsToLocateRetriever;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ListOrganizationsToLocateHandler implements QueryHandler
{
    public function __construct(private OrganizationsToLocateRetriever $organizationsToLocateRetriever, private Prospectors $prospectors)
    {
    }

    public function __invoke(ListOrganizationsToLocate $query, ListOrganizationsToLocateOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));

        $output->present($this->organizationsToLocateRetriever->sliceOf($prospector->accountId, $query->after, $query->max));
    }
}
