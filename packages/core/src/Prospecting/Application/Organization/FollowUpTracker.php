<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization;

use Prospecter\Core\Prospecting\Application\LatestExchanges;
use Prospecter\Core\Prospecting\Application\Port\FollowUpSourceRetriever;
use Prospecter\Core\Prospecting\Application\Port\ToDoListRetriever;
use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\Prospecting\Contract\Event\OrganizationStatusChanged;
use Prospecter\Core\Prospecting\Domain\Event\InterlocutorsOfOpenOpportunitiesChanged;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Model\Due;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OpenOpportunity;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityState;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationOpportunities;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Recomputes an organization's follow-up from the exchanges and to-dos it keeps, whatever changed and in whatever
 * order the changes come. An organization the account no longer prospects loses its follow-up. A change to an
 * exchange or a to-do asks for it, and so does a rebuild. When its prospecting status changes, the other contexts are
 * told.
 */
final readonly class FollowUpTracker
{
    public function __construct(
        private FollowUpSourceRetriever $sources,
        private LatestExchanges $latestExchanges,
        private ToDoListRetriever $toDos,
        private FollowUpRepository $followUps,
        private OrganizationRepository $organizations,
        private Events $events,
    ) {
    }

    public function track(AccountId $accountId, OrganizationId $organization, \DateTimeImmutable $asOf, ?ExchangeId $trigger = null): void
    {
        $this->recompute($accountId, $organization, $asOf, $trigger, static fn (FollowUp $followUp): FollowUp => $followUp);
    }

    /**
     * Counts an opportunity open, won or lost with the organization, or no longer counts it once it is erased.
     */
    public function trackOpportunity(AccountId $accountId, OrganizationId $organization, OpenOpportunity $opportunity, OpportunityState $state, \DateTimeImmutable $asOf): void
    {
        $this->recompute($accountId, $organization, $asOf, null, static fn (FollowUp $followUp): FollowUp => match ($state) {
            OpportunityState::Open => $followUp->opening($opportunity),
            OpportunityState::Won => $followUp->winning($opportunity->id),
            OpportunityState::Lost => $followUp->losing($opportunity->id),
            OpportunityState::Erased => $followUp->erasing($opportunity->id),
        });
    }

    /**
     * Recomputes it with the opportunities Sales says were won with the organization, and those still open.
     */
    public function rebuild(AccountId $accountId, OrganizationId $organization, OrganizationOpportunities $opportunities, \DateTimeImmutable $asOf): void
    {
        $this->recompute($accountId, $organization, $asOf, null, static fn (FollowUp $followUp): FollowUp => $followUp->wonThrough($opportunities->won)->openThrough($opportunities->open));
    }

    /**
     * @param \Closure(FollowUp): FollowUp $withTheOpportunities from the recomputed follow-up, with the opportunities the kept one knew
     */
    private function recompute(AccountId $accountId, OrganizationId $organization, \DateTimeImmutable $asOf, ?ExchangeId $trigger, \Closure $withTheOpportunities): void
    {
        if (!$this->isProspected($accountId, $organization)) {
            $this->followUps->remove($accountId, $organization);

            return;
        }

        $kept = $this->followUps->ofOrganizations($accountId, [$organization])[0] ?? null;
        $followUp = FollowUp::of($accountId, $organization, $this->latestExchanges->tracked($accountId, $this->sources->exchangesOf($accountId, $organization, $asOf), $trigger), $this->openToDosOf($organization));

        $followUp = $withTheOpportunities($followUp->keepingTheOpportunitiesOf($kept));
        $this->followUps->save($followUp);

        if ($followUp->changesTheStatusOf($kept)) {
            $this->events->publish(new OrganizationStatusChanged($accountId->value, $organization->value, $followUp->prospectingStatus()->value, $asOf));
        }

        $interlocutors = $followUp->interlocutorsChangedSince($kept);
        if ([] !== $interlocutors) {
            $this->events->publish(new InterlocutorsOfOpenOpportunitiesChanged($accountId, $organization, $interlocutors, $asOf));
        }
    }

    private function isProspected(AccountId $accountId, OrganizationId $organization): bool
    {
        try {
            return $this->organizations->get($organization)->isProspectedBy($accountId);
        } catch (UnknownOrganization) {
            return false;
        }
    }

    /**
     * @return list<Due>
     */
    private function openToDosOf(OrganizationId $organization): array
    {
        $open = array_filter($this->toDos->keptFor($organization), static fn (ToDoInList $toDo): bool => !$toDo->isDone());

        return array_values(array_map(static fn (ToDoInList $toDo): Due => new Due($toDo->dueOn, $toDo->dueAt), $open));
    }
}
