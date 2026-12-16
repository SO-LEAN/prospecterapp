<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Something that happened to a sign-up. Its account is the one the sign-up opens once accepted, or the one the person
 * joins once the sign-up is attached. No member did it: the person signing up is not a member yet.
 *
 * @extends DomainEvent<null>
 */
abstract readonly class SignUpEvent extends DomainEvent
{
    public function __construct(AccountId $accountId, public SignUpId $signUpId, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, null, $occurredAt);
    }

    public function subject(): SignUpId
    {
        return $this->signUpId;
    }
}
