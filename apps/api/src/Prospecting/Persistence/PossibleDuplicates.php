<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\PossibleDuplicate;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the organizations that the documents' organizations may duplicate, with their names. It reads them in one
 * batch from the items that `DynamoOrganizationRepository` writes. An organization no longer prospected is absent.
 */
final class PossibleDuplicates
{
    /**
     * @param list<array<string, mixed>> $documents
     *
     * @return array<string, list<PossibleDuplicate>> each document's possible duplicates, indexed by its id
     */
    public static function of(#[Target] Table $prospectingTable, array $documents): array
    {
        $ids = array_values(array_unique(array_merge(...array_map(self::idsOf(...), $documents))));
        $named = [];

        foreach ($prospectingTable->items(array_map(static fn (string $id): array => [OrganizationKeys::organization($id), OrganizationKeys::ORGANIZATION], $ids)) as $item) {
            $organization = Typed::document($item['organization']);
            $id = Typed::string($organization['id']);
            $named[$id] = new PossibleDuplicate($id, Documents::legalIdentityOf($organization['legalIdentity'])->fullName());
        }

        return array_combine(
            Typed::strings(array_column($documents, 'id')),
            array_map(static fn (array $document): array => array_values(array_filter(array_map(static fn (string $id): ?PossibleDuplicate => $named[$id] ?? null, self::idsOf($document)))), $documents),
        );
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return list<string>
     */
    private static function idsOf(array $document): array
    {
        return Typed::strings($document['possibleDuplicates'] ?? []);
    }
}
