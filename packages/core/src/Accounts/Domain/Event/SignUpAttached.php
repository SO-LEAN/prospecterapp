<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class SignUpAttached extends SignUpEvent
{
    /**
     * @param list<string> $roles the codes of the roles the person works with (`ROLE_PROSPECTOR`...)
     */
    public function __construct(AccountId $accountId, SignUpId $signUpId, public ProfileId $memberProfile, public array $roles, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $signUpId, $occurredAt);
    }
}
