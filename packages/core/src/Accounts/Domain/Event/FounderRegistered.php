<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The founder who opened the account is its first member, with every role. The founder is the member who did it.
 */
final readonly class FounderRegistered extends AccountEvent
{
    public function __construct(AccountId $accountId, MemberId $by, public ProfileId $profile, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $occurredAt);
    }
}
