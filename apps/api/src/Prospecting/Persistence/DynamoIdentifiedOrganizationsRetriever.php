<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\SearchIndexes;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Identification\IdentifyOrganizations\IdentifiedOrganizations;
use Prospecter\Core\Prospecting\Application\Identification\IdentifyOrganizations\MatchedClues;
use Prospecter\Core\Prospecting\Application\Identification\IdentifyOrganizations\NamedAlike;
use Prospecter\Core\Prospecting\Application\Port\IdentifiedOrganizationsRetriever;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\CandidateResponse;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\OrganizationClues;
use Prospecter\Core\Prospecting\Domain\Model\CorporateNameKey;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationKeys as Keys;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReference;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the account's organizations that some clues designate, from the reservations that
 * `DynamoOrganizationRepository` writes (`SIRET#`, `REFERENCE#`, `WEBSITE#`, `EMAIL#`), then their items in one
 * batch. When no key designates one, it finds those named alike through the search indexes (ADR 0071). It does not
 * restore the organizations (ADR 0088).
 */
final readonly class DynamoIdentifiedOrganizationsRetriever implements IdentifiedOrganizationsRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    /**
     * @param list<OrganizationClues> $clues
     */
    public function identifiedBy(AccountId $accountId, array $clues): IdentifiedOrganizations
    {
        return new IdentifiedOrganizations(array_map(fn (OrganizationClues $clues): MatchedClues => $this->matched($accountId, $clues), $clues));
    }

    private function matched(AccountId $accountId, OrganizationClues $clues): MatchedClues
    {
        $keys = Keys::among($clues->siret, $clues->links, $clues->website, $clues->emails);
        $designated = $this->named($this->designatedBy($accountId, $keys));

        return [] === $designated ? new MatchedClues($clues, [], $this->namedAlike($accountId, CorporateNameKey::of($clues->name))) : new MatchedClues($clues, $designated);
    }

    /**
     * Reads the newest organizations that the search indexes find by the name's key, then their items in one batch.
     *
     * @return list<NamedAlike>
     */
    private function namedAlike(AccountId $accountId, ?CorporateNameKey $nameKey): array
    {
        $search = SearchKey::of($nameKey?->value);
        if (null === $search) {
            return [];
        }
        $found = SearchIndexes::found($this->prospectingTable, $accountId->value, $search, null, self::NAMED_ALIKE_AT_MOST);
        $documents = Typed::documents(array_column($this->prospectingTable->itemsInTheOrderOf($found, OrganizationKeys::ORGANIZATION), 'organization'));

        return array_map(static fn (array $document): NamedAlike => new NamedAlike(Typed::string($document['id']), Documents::legalIdentityOf($document['legalIdentity'])->fullName(), Documents::addressOf($document['address'])?->city), $documents);
    }

    /**
     * The ids of the organizations the keys designate, each one once, the surest key first.
     *
     * @return list<string>
     */
    private function designatedBy(AccountId $accountId, Keys $keys): array
    {
        $account = $accountId->value;

        return array_values(array_unique(array_filter([
            null === $keys->siret ? null : $this->holderOf(OrganizationKeys::SIRET, $account, $keys->siret->value),
            ...array_map(fn (ExternalReference $reference): ?string => $this->holderOf(OrganizationKeys::REFERENCE, $account, $reference->key()), $keys->references),
            null === $keys->website ? null : $this->holderOf(OrganizationKeys::WEBSITE, $account, $keys->website->domain()),
            ...array_map(fn (Email $email): ?string => $this->holderOf(OrganizationKeys::EMAIL, $account, $email->value), $keys->emails),
            ...array_map(fn (string $domain): ?string => $this->holderOf(OrganizationKeys::WEBSITE, $account, $domain), $keys->emailDomains()),
        ])));
    }

    private function holderOf(string $kind, string $accountId, string $value): ?string
    {
        return Typed::stringOrNull($this->prospectingTable->item(OrganizationKeys::reservation($kind, $accountId, $value), $kind)['ownerId'] ?? null);
    }

    /**
     * @param list<string> $ids
     *
     * @return list<CandidateResponse> in the ids' order, without the organizations that no longer exist
     */
    private function named(array $ids): array
    {
        $items = $this->prospectingTable->itemsInTheOrderOf(array_map(OrganizationKeys::organization(...), $ids), OrganizationKeys::ORGANIZATION);

        return array_map(static fn (array $item): CandidateResponse => self::candidate(Typed::document($item['organization'])), $items);
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function candidate(array $document): CandidateResponse
    {
        $name = Documents::legalIdentityOf($document['legalIdentity'])->fullName();

        return new CandidateResponse(Typed::string($document['id']), '' === $name ? Typed::string(Typed::document($document['contactDetails'])['email']) : $name);
    }
}
