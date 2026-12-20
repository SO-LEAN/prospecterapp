<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Agenda\WorkInProgress;
use Prospecter\Core\Prospecting\Application\Port\WorkInProgressRetriever;
use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Counts what the in-memory retrievers read of a member's planned exchanges and open to-dos, as the adapter counts them.
 */
final readonly class InMemoryWorkInProgressRetriever implements WorkInProgressRetriever
{
    public function __construct(private InMemoryHeldExchangeRetriever $heldExchanges, private InMemoryToDoListRetriever $toDos)
    {
    }

    public function of(AccountId $accountId, MemberId $member, \DateTimeImmutable $at): WorkInProgress
    {
        return new WorkInProgress(
            upcomingExchanges: count($this->heldExchanges->plannedBy($accountId, $member, $at)),
            openToDos: count(array_filter($this->toDos->stillToDoBy($member), static fn (ToDoInList $toDo): bool => $accountId->value === $toDo->accountId)),
        );
    }
}
