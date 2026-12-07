<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * A member removed the account's logo. The storage still holds its file, at the URL this event carries.
 */
final readonly class AccountLogoRemoved extends AccountEvent
{
    public function __construct(AccountId $accountId, MemberId $by, public string $logo, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, $by, $occurredAt);
    }
}
