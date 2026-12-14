<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * A super administrator accepted the sign-up. Its account opens, founded by the person who signed up, with the given
 * empty profile.
 */
final readonly class SignUpAccepted extends SignUpEvent
{
    public function __construct(AccountId $accountId, SignUpId $signUpId, public ProfileId $founderProfile, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $signUpId, $occurredAt);
    }
}
