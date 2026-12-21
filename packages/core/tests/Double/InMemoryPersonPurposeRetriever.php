<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\PersonalData\Application\Contact\PersonPurpose;
use Prospecter\Core\PersonalData\Application\Contact\PersonPurposes;
use Prospecter\Core\PersonalData\Application\Port\PersonPurposeRetriever;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;

/**
 * Reads the account and the purpose of the persons that the in-memory repository saved, as the adapter reads them
 * from the persons' items.
 */
final readonly class InMemoryPersonPurposeRetriever implements PersonPurposeRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    /**
     * @param list<PersonId> $ids
     */
    public function ofIds(array $ids): PersonPurposes
    {
        $asked = array_map(static fn (PersonId $id): string => $id->value, $ids);
        $found = array_filter($this->database->persons(), static fn (Person $person): bool => in_array($person->id()->value, $asked, true));

        return new PersonPurposes(array_values(array_map(static fn (Person $person): PersonPurpose => new PersonPurpose($person->id()->value, $person->accountId()->value, $person->purpose()->value), $found)));
    }
}
