<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * A super administrator attached the sign-up to an account that already uses Prospecter. The person who signed up
 * joins that account, with the given empty profile and the roles they work with.
 */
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
