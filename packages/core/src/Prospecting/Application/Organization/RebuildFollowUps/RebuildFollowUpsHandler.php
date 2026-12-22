<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\RebuildFollowUps;

use Prospecter\Core\Prospecting\Application\Contact\ContactFollowUpTracker;
use Prospecter\Core\Prospecting\Application\Organization\FollowUpTracker;
use Prospecter\Core\Prospecting\Application\Port\ContactsWithExchangesRetriever;
use Prospecter\Core\Prospecting\Application\Port\KnownContactsRetriever;
use Prospecter\Core\Prospecting\Application\Port\ProspectedOrganizationsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationOpportunities;
use Prospecter\Core\Prospecting\Domain\Port\ReportedOpportunities;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Port\UnitOfWork;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Recomputes the follow-up of every organization that an account prospects, with the opportunities won with it and
 * those still open that Sales lists. Then it recomputes the follow-up of every contact an account exchanged with. It
 * gives one to the organizations and the contacts followed before the follow-ups were kept, and catches up one that
 * lags behind. A unit of work writes at most 100 items, so each follow-up is its own unit, without a command's unit of
 * work.
 */
final readonly class RebuildFollowUpsHandler implements CommandHandler
{
    public function __construct(
        private ProspectedOrganizationsRetriever $organizations,
        private FollowUpTracker $tracker,
        private UnitOfWork $unitOfWork,
        private ReportedOpportunities $reportedOpportunities,
        private ContactsWithExchangesRetriever $contacts,
        private KnownContactsRetriever $knownContacts,
        private ContactFollowUpTracker $contactTracker,
    ) {
    }

    public function __invoke(RebuildFollowUps $command): void
    {
        $reported = [];

        foreach ($this->organizations->all() as $organization => $account) {
            $reported[$account] ??= $this->reportedOpportunities->byOrganizationOf(new AccountId($account));
            $this->inItsOwnUnit(fn () => $this->tracker->rebuild(new AccountId($account), new OrganizationId($organization), $reported[$account][$organization] ?? new OrganizationOpportunities(), $command->executedAt));
        }

        $this->rebuildTheContacts($command->executedAt);
    }

    /**
     * A contact is named once for each exchange with them and for each organization that names them, and their
     * follow-up is recomputed once.
     */
    private function rebuildTheContacts(\DateTimeImmutable $asOf): void
    {
        $rebuilt = [];

        foreach ([$this->contacts->all(), $this->knownContacts->all()] as $contacts) {
            $rebuilt = $this->rebuildTheContactsAmong($contacts, $rebuilt, $asOf);
        }
    }

    /**
     * @param iterable<string, string>           $contacts
     * @param array<string, array<string, true>> $rebuilt  the contacts already recomputed, by account
     *
     * @return array<string, array<string, true>> the contacts recomputed so far, by account
     */
    private function rebuildTheContactsAmong(iterable $contacts, array $rebuilt, \DateTimeImmutable $asOf): array
    {
        foreach ($contacts as $contact => $account) {
            if (!isset($rebuilt[$account][$contact])) {
                $rebuilt[$account][$contact] = true;
                $this->inItsOwnUnit(fn () => $this->contactTracker->track(new AccountId($account), new ContactId($contact), $asOf));
            }
        }

        return $rebuilt;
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
