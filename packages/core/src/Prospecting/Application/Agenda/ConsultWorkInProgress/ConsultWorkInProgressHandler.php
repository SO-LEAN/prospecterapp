<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ConsultWorkInProgress;

use Prospecter\Core\Prospecting\Application\Agenda\WorkInProgress;
use Prospecter\Core\Prospecting\Application\Port\HeldExchangeRetriever;
use Prospecter\Core\Prospecting\Application\Port\ToDoListRetriever;
use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Counts what a member still has in progress. The lists are counted whole: one member's planned exchanges and open
 * to-dos (ADR 0075).
 */
final readonly class ConsultWorkInProgressHandler implements QueryHandler
{
    public function __construct(private HeldExchangeRetriever $heldExchanges, private ToDoListRetriever $toDos)
    {
    }

    public function __invoke(ConsultWorkInProgress $query, ConsultWorkInProgressOutput $output): void
    {
        $member = new MemberId($query->memberId);

        $output->present(new WorkInProgress(
            upcomingExchanges: count($this->heldExchanges->plannedBy(new AccountId($query->accountId), $member, $query->at)),
            openToDos: $this->openToDosIn($query->accountId, $member),
        ));
    }

    private function openToDosIn(string $accountId, MemberId $member): int
    {
        return count(array_filter($this->toDos->stillToDoBy($member), static fn (ToDoInList $toDo): bool => $accountId === $toDo->accountId));
    }
}
