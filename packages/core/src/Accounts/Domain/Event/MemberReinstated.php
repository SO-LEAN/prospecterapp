<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An administrator invited back a member they had removed. The member signs in again, with the roles given, and finds
 * what they did under their own id. The other contexts read the member when they need them, so the event stays in
 * Accounts.
 */
final readonly class MemberReinstated extends DomainEvent
{
    /**
     * @param list<string> $roles the values of the member's roles from now on, the right to sign in included
     */
    public function __construct(AccountId $accountId, MemberId $by, public MemberId $memberId, public array $roles, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $occurredAt);
    }

    public function subject(): MemberId
    {
        return $this->memberId;
    }
}
