<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An administrator changed the roles a member works with. The other contexts read the roles when they need them, so
 * the event stays in Accounts.
 */
final readonly class MemberRolesChanged extends DomainEvent
{
    /**
     * @param list<Role> $roles the member's roles from now on, the right to sign in included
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
