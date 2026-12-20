<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An administrator reset the second factor of a member who lost it. The member signs in with their password alone
 * until they add a new one. The event stays in Accounts.
 */
final readonly class SecondFactorReset extends DomainEvent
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
