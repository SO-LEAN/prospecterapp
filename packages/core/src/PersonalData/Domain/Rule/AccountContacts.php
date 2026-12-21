<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Rule;

use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * An account's contacts are the persons it keeps for its prospecting. A member of the account is not one of its
 * contacts. The person and the read model of the persons asked both ask this rule (ADR 0088).
 */
final class AccountContacts
{
    #[\NoDiscard]
    public static function include(AccountId $account, AccountId $accountOfThePerson, Purpose $purposeOfThePerson): bool
    {
        return $accountOfThePerson->equals($account) && Purpose::Prospecting === $purposeOfThePerson;
    }
}
