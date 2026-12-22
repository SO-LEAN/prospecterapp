<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\WhichEmailsHaveTheseOrganizations;

use Prospecter\Core\Prospecting\Application\Port\OrganizationAccountRetriever;
use Prospecter\Core\Prospecting\Contract\Service\WhichEmailsHaveTheseOrganizations\WhichEmailsHaveTheseOrganizations;
use Prospecter\Core\Prospecting\Contract\Service\WhichEmailsHaveTheseOrganizations\WhichEmailsHaveTheseOrganizationsOutput;
use Prospecter\Core\Prospecting\Contract\Service\WhichEmailsHaveTheseOrganizations\WhichEmailsHaveTheseOrganizationsService;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class WhichEmailsHaveTheseOrganizationsHandler implements QueryHandler, WhichEmailsHaveTheseOrganizationsService
{
    public function __construct(private OrganizationAccountRetriever $organizationAccountRetriever)
    {
    }

    public function __invoke(WhichEmailsHaveTheseOrganizations $query, WhichEmailsHaveTheseOrganizationsOutput $output): void
    {
        $organizations = $this->organizationAccountRetriever->ofIds(array_map(static fn (string $id): OrganizationId => new OrganizationId($id), $query->organizationIds));

        $output->present($organizations->emailsProspectedBy(new AccountId($query->accountId)));
    }
}
