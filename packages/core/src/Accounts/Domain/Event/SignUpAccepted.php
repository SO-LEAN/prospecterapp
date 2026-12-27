<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class SignUpAccepted extends SignUpEvent
{
    public function __construct(AccountId $accountId, SignUpId $signUpId, public ProfileId $founderProfile, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $signUpId, $occurredAt);
    }
}
