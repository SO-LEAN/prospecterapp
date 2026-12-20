<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use Prospecter\Core\Prospecting\Application\Agenda\WorkInProgress;
use Prospecter\Core\Prospecting\Application\Port\WorkInProgressRetriever;
use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Counts what a member still has in progress from their links in the table: the exchanges in their agenda, and the
 * to-dos they still have to do, of the account only.
 */
final readonly class DynamoWorkInProgressRetriever implements WorkInProgressRetriever
{
    public function __construct(private DynamoHeldExchangeRetriever $heldExchanges, private DynamoToDoListRetriever $toDos)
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
