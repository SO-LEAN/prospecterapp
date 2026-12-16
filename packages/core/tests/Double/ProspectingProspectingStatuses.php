<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Port\ProspectingStatuses;
use Prospecter\Core\Prospecting\Contract\Service\ConsultProspectingStatuses\ConsultProspectingStatuses;
use Prospecter\Core\Prospecting\Contract\Service\ConsultProspectingStatuses\ConsultProspectingStatusesService;
use Prospecter\Core\Prospecting\Contract\Service\ConsultProspectingStatuses\KeptProspectingStatuses;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The API's anticorruption layer in the scenarios (ADR 0045, 0089). Campaigns reads the statuses that Prospecting
 * gives through its published service.
 */
final readonly class ProspectingProspectingStatuses implements ProspectingStatuses
{
    public function __construct(private ConsultProspectingStatusesService $consultProspectingStatusesService)
    {
    }

    public function ofOrganizations(AccountId $accountId, array $organizations): array
    {
        return array_map(ProspectingStatus::from(...), $this->ask($accountId, array_map(strval(...), $organizations), [])->organizations);
    }

    public function ofContacts(AccountId $accountId, array $contacts): array
    {
        return array_map(ProspectingStatus::from(...), $this->ask($accountId, [], array_map(strval(...), $contacts))->contacts);
    }

    /**
     * @param list<string> $organizations
     * @param list<string> $contacts
     */
    private function ask(AccountId $accountId, array $organizations, array $contacts): KeptProspectingStatuses
    {
        $kept = new KeptProspectingStatuses();
        ($this->consultProspectingStatusesService)(new ConsultProspectingStatuses($accountId->value, $organizations, $contacts), $kept);

        return $kept;
    }
}
