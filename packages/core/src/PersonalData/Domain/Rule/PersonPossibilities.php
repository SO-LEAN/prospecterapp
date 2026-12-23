<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Rule;

use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\PersonIntent;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\PersonalData\Domain\Model\Reader;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final class PersonPossibilities
{
    /**
     * @return list<PersonIntent>
     */
    #[\NoDiscard]
    public static function given(Reader $reader, PersonId $person, AccountId $accountOfThePerson, Purpose $purpose): array
    {
        if (!PersonReading::isReachableBy($reader, $accountOfThePerson)) {
            return [];
        }

        return array_values(array_filter(PersonIntent::cases(), static fn (PersonIntent $intent): bool => self::allows($intent, $reader, $person, $purpose)));
    }

    #[\NoDiscard]
    public static function allows(PersonIntent $intent, Reader $reader, PersonId $person, Purpose $purpose): bool
    {
        $isAContactManagedByTheReader = Purpose::Prospecting === $purpose && $reader->readsPersonalData;

        return $intent->concernsAContactOnly() ? $isAContactManagedByTheReader : $person->equals($reader->personId) || $isAContactManagedByTheReader;
    }
}
