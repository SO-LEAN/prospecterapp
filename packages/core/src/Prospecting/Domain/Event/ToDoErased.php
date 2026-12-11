<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Event;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * A to-do was erased. It names the organizations that still kept it, whose follow-ups no longer count it.
 */
final readonly class ToDoErased extends ToDoEvent
{
    /**
     * @param list<OrganizationId> $keptFor
     */
    public function __construct(AccountId $accountId, MemberId $by, ToDoId $toDo, \DateTimeImmutable $occurredAt, public array $keptFor = [])
    {
        parent::__construct($accountId, $by, $toDo, $occurredAt);
    }
}
