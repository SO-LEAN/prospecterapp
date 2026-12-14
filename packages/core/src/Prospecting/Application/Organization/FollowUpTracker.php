<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization;

use Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Port\FollowUpSourceRetriever;
use Prospecter\Core\Prospecting\Application\Port\HeldExchangeRetriever;
use Prospecter\Core\Prospecting\Application\Port\ToDoListRetriever;
use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Model\Due;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Recomputes an organization's follow-up from the exchanges and to-dos it keeps, whatever changed and in whatever
 * order the changes come. The organization's timeline may lag behind, so the exchange whose change asks for it is read
 * by its key. An organization the account no longer prospects loses its follow-up. A change to an exchange or a to-do
 * asks for it, and so does a rebuild.
 */
final readonly class FollowUpTracker
{
    public function __construct(
        private FollowUpSourceRetriever $sources,
        private HeldExchangeRetriever $heldExchanges,
        private ToDoListRetriever $toDos,
        private FollowUpRepository $followUps,
        private OrganizationRepository $organizations,
    ) {
    }

    public function track(AccountId $accountId, OrganizationId $organization, \DateTimeImmutable $asOf, ?ExchangeId $trigger = null): void
    {
        $this->recompute($accountId, $organization, $asOf, $trigger, static fn (array $won): array => $won);
    }

    /**
     * Counts an opportunity won with the organization, or no longer counts it once it is erased.
     */
    public function trackOpportunity(AccountId $accountId, OrganizationId $organization, OpportunityId $opportunity, bool $won, \DateTimeImmutable $asOf): void
    {
        $this->recompute($accountId, $organization, $asOf, null, static function (array $kept) use ($opportunity, $won): array {
            $others = array_values(array_filter($kept, static fn (OpportunityId $one): bool => !$one->equals($opportunity)));

            return $won ? [...$others, $opportunity] : $others;
        });
    }

    /**
     * Recomputes it with the opportunities Sales says were won with the organization.
     *
     * @param list<OpportunityId> $wonOpportunities
     */
    public function rebuild(AccountId $accountId, OrganizationId $organization, array $wonOpportunities, \DateTimeImmutable $asOf): void
    {
        $this->recompute($accountId, $organization, $asOf, null, static fn (): array => $wonOpportunities);
    }

    /**
     * @param \Closure(list<OpportunityId>): list<OpportunityId> $wonOpportunities from those the follow-up kept
     */
    private function recompute(AccountId $accountId, OrganizationId $organization, \DateTimeImmutable $asOf, ?ExchangeId $trigger, \Closure $wonOpportunities): void
    {
        if (!$this->isProspected($accountId, $organization)) {
            $this->followUps->remove($accountId, $organization);

            return;
        }

        $kept = $this->followUps->ofOrganizations($accountId, [$organization])[0] ?? null;
        $followUp = FollowUp::of($accountId, $organization, $this->exchangesOf($accountId, $organization, $asOf, $trigger), $this->openToDosOf($organization));

        $this->followUps->save($followUp->wonThrough($wonOpportunities($kept?->wonOpportunities() ?? [])));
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
     * @return list<TrackedExchange>
     */
    private function exchangesOf(AccountId $accountId, OrganizationId $organization, \DateTimeImmutable $asOf, ?ExchangeId $trigger): array
    {
        $exchanges = array_column(array_map(static fn (HeldExchange $exchange): array => [$exchange->id, $exchange], $this->sources->exchangesOf($accountId, $organization, $asOf)), 1, 0);

        if (null !== $trigger) {
            unset($exchanges[$trigger->value]);

            foreach ($this->heldExchanges->ofIds($accountId, [$trigger]) as $changed) {
                $exchanges[$changed->id] = $changed;
            }
        }

        return array_values(array_map(static fn (HeldExchange $exchange): TrackedExchange => $exchange->tracked(), $exchanges));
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
