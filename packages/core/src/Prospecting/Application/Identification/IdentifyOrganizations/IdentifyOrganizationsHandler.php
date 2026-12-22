<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Identification\IdentifyOrganizations;

use Prospecter\Core\Prospecting\Application\Port\IdentifiedOrganizationsRetriever;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\IdentifyOrganizations;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\IdentifyOrganizationsOutput;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\IdentifyOrganizationsService;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class IdentifyOrganizationsHandler implements QueryHandler, IdentifyOrganizationsService
{
    public function __construct(
        private IdentifiedOrganizationsRetriever $identifiedOrganizationsRetriever,
        private Prospectors $prospectors,
    ) {
    }

    public function __invoke(IdentifyOrganizations $query, IdentifyOrganizationsOutput $output): void
    {
        $accountId = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId))->accountId;

        $output->present($this->identifiedOrganizationsRetriever->identifiedBy($accountId, $query->clues)->published());
    }
}
