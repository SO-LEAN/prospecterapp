<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\TrackFollowUp;

use Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Port\FollowUpSourceRetriever;
use Prospecter\Core\Prospecting\Application\Port\HeldExchangeRetriever;
use Prospecter\Core\Prospecting\Application\Port\ToDoListRetriever;
use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\Due;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Recomputes an organization's follow-up from the exchanges and to-dos it keeps, whatever changed and in whatever
 * order the changes come. The organization's timeline may lag behind, so the exchange whose change asks for it is read
 * by its key. An organization the account no longer prospects loses its follow-up.
 */
final readonly class TrackFollowUpHandler implements CommandHandler
{
    public function __construct(
        private FollowUpSourceRetriever $sources,
        private HeldExchangeRetriever $heldExchanges,
        private ToDoListRetriever $toDos,
        private FollowUpRepository $followUps,
        private OrganizationRepository $organizations,
    ) {
    }

    public function __invoke(TrackFollowUp $command): void
    {
        $accountId = new AccountId($command->accountId);
        $organization = new OrganizationId($command->organizationId);

        if (!$this->isProspected($accountId, $organization)) {
            $this->followUps->remove($accountId, $organization);

            return;
        }

        $this->followUps->save(FollowUp::of($accountId, $organization, $this->exchangesOf($command, $accountId, $organization), $this->openToDosOf($organization)));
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
    private function exchangesOf(TrackFollowUp $command, AccountId $accountId, OrganizationId $organization): array
    {
        $exchanges = array_column(array_map(static fn (HeldExchange $exchange): array => [$exchange->id, $exchange], $this->sources->exchangesOf($accountId, $organization, $command->executedAt)), 1, 0);

        if (null !== $command->exchangeId) {
            unset($exchanges[$command->exchangeId]);

            foreach ($this->heldExchanges->ofIds($accountId, [new ExchangeId($command->exchangeId)]) as $trigger) {
                $exchanges[$trigger->id] = $trigger;
            }
        }

        return array_values(array_map(static fn (HeldExchange $exchange): TrackedExchange => new TrackedExchange(new ExchangeId($exchange->id), ExchangeStatus::from($exchange->status), $exchange->startsAt, Channel::from($exchange->channel)), $exchanges));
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
