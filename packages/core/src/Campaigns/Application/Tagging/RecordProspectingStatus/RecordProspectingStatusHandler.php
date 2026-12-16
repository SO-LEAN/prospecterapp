<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\RecordProspectingStatus;

use Prospecter\Core\Campaigns\Application\Tagging\ProspectingStatusRecorder;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\HolderKind;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Port\ProspectingStatuses;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Keeps the prospecting status of an organization or a contact, which sets the tag of its status (ADR 0138). The
 * changes may arrive in any order, so it reads the status again from Prospecting rather than from the change.
 */
final readonly class RecordProspectingStatusHandler implements CommandHandler
{
    public function __construct(private ProspectingStatuses $prospectingStatuses, private ProspectingStatusRecorder $recorder)
    {
    }

    public function __invoke(RecordProspectingStatus $command): void
    {
        $accountId = new AccountId($command->accountId);
        $holder = Holder::of($command->holderKind, $command->holderId);

        $this->recorder->record($accountId, $holder, $this->statusOf($accountId, $holder));
    }

    private function statusOf(AccountId $accountId, Holder $holder): ProspectingStatus
    {
        $statuses = match ($holder->kind) {
            HolderKind::Organization => $this->prospectingStatuses->ofOrganizations($accountId, [new OrganizationId($holder->id->value)]),
            HolderKind::Contact => $this->prospectingStatuses->ofContacts($accountId, [new ContactId($holder->id->value)]),
        };

        return $statuses[$holder->id->value];
    }
}
