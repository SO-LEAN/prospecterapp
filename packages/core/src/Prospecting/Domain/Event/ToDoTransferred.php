<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Event;

use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The to-do's holder transferred its contact to a colleague. The colleague holds the to-do from then on.
 */
final readonly class ToDoTransferred extends ToDoEvent
{
    public function __construct(AccountId $accountId, MemberId $by, ToDoId $toDo, public MemberId $colleague, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $toDo, $occurredAt);
    }
}
