<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Facts\ConsultProspectingStatuses;

use Prospecter\Core\Prospecting\Contract\Service\ConsultProspectingStatuses\ConsultProspectingStatuses;
use Prospecter\Core\Prospecting\Contract\Service\ConsultProspectingStatuses\ConsultProspectingStatusesOutput;
use Prospecter\Core\Prospecting\Contract\Service\ConsultProspectingStatuses\ConsultProspectingStatusesService;
use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;
use Prospecter\Core\Prospecting\Domain\Repository\ContactFollowUpRepository;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the statuses in the account's follow-ups, those of the organizations and those of the contacts.
 */
final readonly class ConsultProspectingStatusesHandler implements QueryHandler, ConsultProspectingStatusesService
{
    public function __construct(private FollowUpRepository $followUps, private ContactFollowUpRepository $contactFollowUps)
    {
    }

    public function __invoke(ConsultProspectingStatuses $query, ConsultProspectingStatusesOutput $output): void
    {
        $accountId = new AccountId($query->accountId);
        $organizations = $this->followUps->ofOrganizations($accountId, array_map(static fn (string $id): OrganizationId => new OrganizationId($id), $query->organizationIds));
        $contacts = $this->contactFollowUps->ofContacts($accountId, array_map(static fn (string $id): ContactId => new ContactId($id), $query->contactIds));

        $output->present(
            [...self::neverContacted($query->organizationIds), ...array_column(array_map(static fn (FollowUp $followUp): array => [$followUp->organization()->value, $followUp->prospectingStatus()->value], $organizations), 1, 0)],
            [...self::neverContacted($query->contactIds), ...array_column(array_map(static fn (ContactFollowUp $followUp): array => [$followUp->contact()->value, $followUp->prospectingStatus()->value], $contacts), 1, 0)],
        );
    }

    /**
     * @param list<string> $ids
     *
     * @return array<string, string>
     */
    private static function neverContacted(array $ids): array
    {
        return array_fill_keys($ids, ProspectingStatus::NeverContacted->value);
    }
}
