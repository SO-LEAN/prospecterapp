<?php

declare(strict_types=1);

namespace App\PersonalData\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\PersonalData\Application\Contact\PersonPurpose;
use Prospecter\Core\PersonalData\Application\Contact\PersonPurposes;
use Prospecter\Core\PersonalData\Application\Port\PersonPurposeRetriever;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the account and the purpose of the persons in the items that `DynamoPersonRepository` writes, in one batch.
 * It does not restore the persons (ADR 0088).
 */
final readonly class DynamoPersonPurposeRetriever implements PersonPurposeRetriever
{
    public function __construct(#[Target] private Table $personalDataTable)
    {
    }

    /**
     * @param list<PersonId> $ids
     */
    public function ofIds(array $ids): PersonPurposes
    {
        $items = $this->personalDataTable->items(array_map(static fn (PersonId $id): array => [PersonalDataKeys::person($id->value), PersonalDataKeys::PERSON], $ids));

        return new PersonPurposes(array_map(self::purposeOf(...), $items));
    }

    /**
     * @param array<string, mixed> $item
     */
    private static function purposeOf(array $item): PersonPurpose
    {
        $person = Typed::document($item['person']);

        return new PersonPurpose(Typed::string($person['id']), Typed::string($person['accountId']), Typed::string($person['purpose']));
    }
}
