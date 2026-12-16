<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\RebuildTags;

use Prospecter\Core\Campaigns\Application\Tagging\FactRecorder;
use Prospecter\Core\Campaigns\Application\Tagging\ProspectingStatusRecorder;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Port\ContactsReach;
use Prospecter\Core\Campaigns\Domain\Port\OrganizationsAndTheirContacts;
use Prospecter\Core\Campaigns\Domain\Port\ProspectingStatuses;
use Prospecter\Core\Campaigns\Domain\Port\TaggedAccounts;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Port\UnitOfWork;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Records again the facts about each account's organizations and contacts, as Prospecting and PersonalData give them
 * now. It goes through the same succession as the worker (ADR 0141). It needs no version and no wait, because the facts
 * replace each other by revision. A rebuilt fact also replaces the kept fact at the same revision. Then it records the
 * status of each organization and contact present, as Prospecting gives it now (ADR 0138). Each fact and each status is
 * its own unit of work, without a command's unit of work.
 */
final readonly class RebuildTagsHandler implements CommandHandler
{
    public function __construct(
        private TaggedAccounts $accounts,
        private OrganizationsAndTheirContacts $organizations,
        private ContactsReach $contacts,
        private FactRecorder $recorder,
        private UnitOfWork $unitOfWork,
        private ProspectingStatuses $prospectingStatuses,
        private ProspectingStatusRecorder $statusRecorder,
    ) {
    }

    public function __invoke(RebuildTags $command): void
    {
        foreach ($this->accountsOf($command) as $accountId) {
            $organizations = [];
            $contacts = [];

            foreach ($this->organizations->of($accountId) as $fact) {
                $this->inItsOwnUnit(fn () => $this->recorder->recordAgain($fact));
                $organizations[] = $fact->id;
            }

            foreach ($this->contacts->of($accountId) as $fact) {
                $this->inItsOwnUnit(fn () => $this->recorder->recordAgain($fact));
                $contacts[] = $fact->id;
            }

            $this->recordTheStatuses($accountId, $organizations, $contacts);
        }
    }

    /**
     * @param list<OrganizationId> $organizations
     * @param list<ContactId>      $contacts
     */
    private function recordTheStatuses(AccountId $accountId, array $organizations, array $contacts): void
    {
        $holders = [
            ...array_map(Holder::organization(...), $organizations),
            ...array_map(Holder::contact(...), $contacts),
        ];
        $statuses = [
            ...$this->prospectingStatuses->ofOrganizations($accountId, $organizations),
            ...$this->prospectingStatuses->ofContacts($accountId, $contacts),
        ];

        foreach ($holders as $holder) {
            $this->inItsOwnUnit(fn () => $this->statusRecorder->record($accountId, $holder, $statuses[$holder->id->value] ?? ProspectingStatus::NeverContacted));
        }
    }

    /**
     * @return iterable<AccountId>
     */
    private function accountsOf(RebuildTags $command): iterable
    {
        return null === $command->accountId ? $this->accounts->all() : [new AccountId($command->accountId)];
    }

    /**
     * @param \Closure(): void $step
     */
    private function inItsOwnUnit(\Closure $step): void
    {
        $this->unitOfWork->begin();

        try {
            $step();
            $this->unitOfWork->commit();
        } finally {
            $this->unitOfWork->discard();
        }
    }
}
