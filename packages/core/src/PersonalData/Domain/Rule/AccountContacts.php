<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Rule;

use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class AccountContacts
{
    #[\NoDiscard]
    public static function include(AccountId $account, AccountId $personAccount, Purpose $personPurpose): bool
    {
        return $personAccount->equals($account) && Purpose::Prospecting === $personPurpose;
    }
}
