<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Rule;

use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\PersonalData\Domain\Model\Reader;
use Prospecter\Core\PersonalData\Domain\Model\Reading;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final class PersonReading
{
    #[\NoDiscard]
    public static function isReachableBy(Reader $reader, AccountId $accountOfThePerson): bool
    {
        return $accountOfThePerson->equals($reader->accountId);
    }

    #[\NoDiscard]
    public static function by(Reader $reader, PersonId $person): Reading
    {
        return $person->equals($reader->personId) || $reader->readsPersonalData ? Reading::Clear : Reading::Masked;
    }

    /**
     * A contact's name tells who an exchange is with, and a colleague's e-mail tells who is in the team (ADR 0129).
     */
    #[\NoDiscard]
    public static function ofTheEmail(Reader $reader, PersonId $person, Purpose $purpose): Reading
    {
        return Purpose::Membership === $purpose ? Reading::Clear : self::by($reader, $person);
    }

    #[\NoDiscard]
    public static function showsPossibleDuplicatesTo(Reader $reader): bool
    {
        return $reader->readsPersonalData;
    }
}
