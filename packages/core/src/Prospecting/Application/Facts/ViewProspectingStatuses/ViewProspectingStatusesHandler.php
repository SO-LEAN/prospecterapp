<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Facts\ViewProspectingStatuses;

use Prospecter\Core\Prospecting\Application\Port\ProspectingStatusesRetriever;
use Prospecter\Core\Prospecting\Contract\Service\ViewProspectingStatuses\ViewProspectingStatuses;
use Prospecter\Core\Prospecting\Contract\Service\ViewProspectingStatuses\ViewProspectingStatusesOutput;
use Prospecter\Core\Prospecting\Contract\Service\ViewProspectingStatuses\ViewProspectingStatusesService;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the statuses in the account's follow-ups, those of the organizations and those of the contacts.
 */
final readonly class ViewProspectingStatusesHandler implements QueryHandler, ViewProspectingStatusesService
{
    public function __construct(private ProspectingStatusesRetriever $prospectingStatusesRetriever)
    {
    }

    public function __invoke(ViewProspectingStatuses $query, ViewProspectingStatusesOutput $output): void
    {
        $statuses = $this->prospectingStatusesRetriever->of(
            new AccountId($query->accountId),
            array_map(static fn (string $id): OrganizationId => new OrganizationId($id), $query->organizationIds),
            array_map(static fn (string $id): ContactId => new ContactId($id), $query->contactIds),
        );

        $output->present($statuses->ofOrganizations($query->organizationIds), $statuses->ofContacts($query->contactIds));
    }
}
