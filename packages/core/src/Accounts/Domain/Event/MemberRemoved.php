<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An administrator removed a member from the account. The member no longer signs in and leaves the team.
 */
final readonly class MemberRemoved extends DomainEvent
{
    public function __construct(AccountId $accountId, MemberId $by, public MemberId $memberId, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $occurredAt);
    }

    public function subject(): MemberId
    {
        return $this->memberId;
    }
}
