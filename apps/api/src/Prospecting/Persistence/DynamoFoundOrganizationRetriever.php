<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\SearchIndexes;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Organization\NamedOrganizations;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganization;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganizationPage;
use Prospecter\Core\Prospecting\Application\Port\FoundOrganizationRetriever;
use Prospecter\Core\Prospecting\Application\Port\OrganizationsToLocateRetriever;
use Prospecter\Core\Prospecting\Application\Port\OrganizationSummaryRetriever;
use Prospecter\Core\Prospecting\Application\PossibleDuplicate;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Application\Response\FileResponse;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the items `ORGANIZATION#<id>` / `ORGANIZATION` that `DynamoOrganizationRepository` writes, as a list shows
 * them. It does not restore the organizations (ADR 0088). It lists an account's organizations in `GSI1`, finds them
 * through the search indexes (ADR 0071), lists those to locate through their links (ADR 0241), and reads those asked
 * for by their keys.
 */
final readonly class DynamoFoundOrganizationRetriever implements FoundOrganizationRetriever, OrganizationsToLocateRetriever, OrganizationSummaryRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function sliceProspectedBy(AccountId $accountId, ?SearchKey $search, ?string $after, int $max): FoundOrganizationPage
    {
        $items = null === $search
            ? $this->prospectingTable->query(OrganizationKeys::ofAccount($accountId->value), Table::BY_GSI1, $after, $max + 1)
            : $this->prospectingTable->itemsInTheOrderOf(SearchIndexes::found($this->prospectingTable, $accountId->value, $search, null === $after ? null : OrganizationKeys::organization($after), $max + 1), OrganizationKeys::ORGANIZATION);

        return $this->pageOf($items, $max);
    }

    /**
     * Reads all the keys that the search finds in the `NAME` and `EMAIL` indexes, without the organizations' items.
     */
    public function idsFoundBy(AccountId $accountId, SearchKey $search): array
    {
        $keys = SearchIndexes::found($this->prospectingTable, $accountId->value, $search, null, PHP_INT_MAX);

        return array_map(static fn (string $key): OrganizationId => new OrganizationId(OrganizationKeys::idOf($key)), $keys);
    }

    /**
     * Reads the links `TO_LOCATE#<account>` / `ORGANIZATION#<id>` that `DynamoOrganizationRepository` writes while an
     * organization has no geo point, newest first, then the organizations' items.
     */
    public function sliceOf(AccountId $accountId, ?string $after, int $max): FoundOrganizationPage
    {
        $links = $this->prospectingTable->query(OrganizationKeys::toLocate($accountId->value), null, null === $after ? null : OrganizationKeys::organization($after), $max + 1);

        return $this->pageOf($this->prospectingTable->itemsInTheOrderOf(array_map(static fn (array $link): string => Typed::string($link['SK']), $links), OrganizationKeys::ORGANIZATION), $max);
    }

    /**
     * Reads the organizations' items in one `BatchGetItem`, and keeps those that `GSI1` lists in the account.
     *
     * @param list<OrganizationId> $organizations
     */
    public function summariesOf(AccountId $accountId, array $organizations): array
    {
        $items = $this->prospectingTable->itemsInTheOrderOf(array_map(static fn (OrganizationId $organization): string => OrganizationKeys::organization($organization->value), $organizations), OrganizationKeys::ORGANIZATION);
        $account = OrganizationKeys::ofAccount($accountId->value);

        return $this->found(array_values(array_filter($items, static fn (array $item): bool => $account === $item['GSI1PK'])));
    }

    public function named(AccountId $accountId, array $organizations): NamedOrganizations
    {
        return new NamedOrganizations($this->summariesOf($accountId, $organizations));
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    private function pageOf(array $items, int $max): FoundOrganizationPage
    {
        return FoundOrganizationPage::of(Documents::slice($this->found($items), $max, static fn (FoundOrganization $organization): string => $organization->id));
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return list<FoundOrganization>
     */
    private function found(array $items): array
    {
        $documents = Typed::documents(array_column($items, 'organization'));
        $possibleDuplicates = PossibleDuplicates::of($this->prospectingTable, $documents);

        return array_map(static fn (array $document): FoundOrganization => self::foundIn($document, $possibleDuplicates[Typed::string($document['id'])] ?? []), $documents);
    }

    /**
     * @param array<string, mixed>    $document
     * @param list<PossibleDuplicate> $possibleDuplicates
     */
    private static function foundIn(array $document, array $possibleDuplicates): FoundOrganization
    {
        $address = Documents::addressOf($document['address']);
        $geoPoint = Documents::geoPointOf($document['geoPoint']);

        return new FoundOrganization(
            id: Typed::string($document['id']),
            fullName: Documents::legalIdentityOf($document['legalIdentity'])->fullName(),
            postalCode: $address?->postalCode,
            city: $address?->city,
            country: $address?->country,
            logo: FileResponse::orNone(Documents::fileOf($document['logo'])),
            longitude: $geoPoint?->longitude,
            latitude: $geoPoint?->latitude,
            possibleDuplicates: $possibleDuplicates,
            contacts: count(Typed::strings($document['contacts'])),
        );
    }
}
