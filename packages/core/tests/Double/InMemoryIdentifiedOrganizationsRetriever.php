<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Identification\IdentifyOrganizations\IdentifiedOrganizations;
use Prospecter\Core\Prospecting\Application\Identification\IdentifyOrganizations\MatchedClues;
use Prospecter\Core\Prospecting\Application\Identification\IdentifyOrganizations\NamedAlike;
use Prospecter\Core\Prospecting\Application\Port\IdentifiedOrganizationsRetriever;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\CandidateResponse;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\OrganizationClues;
use Prospecter\Core\Prospecting\Domain\Model\CorporateNameKey;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationKeys;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReference;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKeys;

/**
 * Reads the organizations that the in-memory repository saved, by the keys that designate them in their account,
 * then by their name. The adapter reads the reservations and the search indexes that the repository writes in the
 * same way.
 */
final readonly class InMemoryIdentifiedOrganizationsRetriever implements IdentifiedOrganizationsRetriever
{
    public function __construct(private InMemoryDatabase $database)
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
        $designated = $this->designatedBy($accountId, OrganizationKeys::among($clues->siret, $clues->links, $clues->website, $clues->emails));

        return [] === $designated ? new MatchedClues($clues, [], $this->namedAlike($accountId, $clues->name)) : new MatchedClues($clues, array_map(self::candidate(...), $designated));
    }

    /**
     * @return list<Organization>
     */
    private function designatedBy(AccountId $accountId, OrganizationKeys $keys): array
    {
        $designated = array_filter([
            null === $keys->siret ? null : $this->firstOf($accountId, static fn (Organization $organization): bool => $organization->siret()?->value === $keys->siret->value),
            ...array_map(fn (ExternalReference $reference): ?Organization => $this->firstOf($accountId, static fn (Organization $organization): bool => $organization->references()->holds($reference)), $keys->references),
            null === $keys->website ? null : $this->withWebsiteDomain($accountId, $keys->website->domain()),
            ...array_map(fn (Email $email): ?Organization => $this->firstOf($accountId, static fn (Organization $organization): bool => $organization->contactDetails()->email?->value === $email->value), $keys->emails),
            ...array_map(fn (string $domain): ?Organization => $this->withWebsiteDomain($accountId, $domain), $keys->emailDomains()),
        ]);

        $eachOnce = [];
        foreach ($designated as $organization) {
            $eachOnce[$organization->id()->value] ??= $organization;
        }

        return array_values($eachOnce);
    }

    private function withWebsiteDomain(AccountId $accountId, string $domain): ?Organization
    {
        return $this->firstOf($accountId, static fn (Organization $organization): bool => $organization->website()?->domain() === $domain);
    }

    /**
     * @param callable(Organization): bool $designated
     */
    private function firstOf(AccountId $accountId, callable $designated): ?Organization
    {
        return array_find($this->database->organizations(), static fn (Organization $organization): bool => $organization->isProspectedBy($accountId) && $designated($organization));
    }

    /**
     * @return list<NamedAlike>
     */
    private function namedAlike(AccountId $accountId, ?string $name): array
    {
        $nameKey = CorporateNameKey::of($name);
        if (null === $nameKey) {
            return [];
        }
        $prospected = array_values(array_filter($this->database->organizations(), static fn (Organization $organization): bool => $organization->isProspectedBy($accountId)));
        $found = NewestFirst::slice($prospected, static fn (Organization $organization): string => (string) $organization->id(), static fn (Organization $organization): SearchKeys => $organization->searchKeys(), SearchKey::of($nameKey->value), null, self::NAMED_ALIKE_AT_MOST);

        return array_map(self::namedAlikeOne(...), $found->content);
    }

    private static function namedAlikeOne(Organization $organization): NamedAlike
    {
        return new NamedAlike($organization->id()->value, $organization->fullName(), StateOf::the($organization)->objectOrNull('address', Address::class)?->city);
    }

    private static function candidate(Organization $organization): CandidateResponse
    {
        $name = $organization->fullName();

        return new CandidateResponse($organization->id()->value, '' === $name ? (string) $organization->contactDetails()->email : $name);
    }
}
