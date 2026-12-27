<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\WhichAreProspected;

use Prospecter\Core\Prospecting\Application\Port\OrganizationAccountRetriever;
use Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected\WhichAreProspected;
use Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected\WhichAreProspectedOutput;
use Prospecter\Core\Prospecting\Contract\Service\WhichAreProspected\WhichAreProspectedService;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class WhichAreProspectedHandler implements QueryHandler, WhichAreProspectedService
{
    public function __construct(private OrganizationAccountRetriever $organizationAccountRetriever)
    {
    }

    public function __invoke(WhichAreProspected $query, WhichAreProspectedOutput $output): void
    {
        $organizations = $this->organizationAccountRetriever->ofIds(array_map(static fn (string $id): OrganizationId => new OrganizationId($id), $query->organizationIds));

        $output->present($organizations->prospectedBy(new AccountId($query->accountId)));
    }
}
