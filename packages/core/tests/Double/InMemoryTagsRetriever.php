<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Campaigns\Application\Port\OrganizationTagSources;
use Prospecter\Core\Campaigns\Application\Port\TagsRetriever;
use Prospecter\Core\Campaigns\Application\Tagging\SuggestedTags;
use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationFact;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Model\Tag;
use Prospecter\Core\Campaigns\Domain\Model\Tagging;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The DynamoDB retriever in the scenarios: the tags in what the repository saved, read without its getters, and the
 * statuses kept.
 */
final readonly class InMemoryTagsRetriever implements TagsRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    /**
     * @param list<OrganizationId> $organizations
     */
    public function sourcesOfOrganizations(AccountId $accountId, array $organizations): array
    {
        return array_map(fn (OrganizationId $organization): OrganizationTagSources => $this->sourcesOf($accountId, $organization), $organizations);
    }

    public function suggestedIn(AccountId $accountId): SuggestedTags
    {
        return new SuggestedTags($this->carriedIn($accountId), $this->localitiesIn($accountId));
    }

    /**
     * @return list<string>
     */
    private function carriedIn(AccountId $accountId): array
    {
        return array_values(array_unique(array_merge([], ...array_map(self::tagsOf(...), $this->database->taggingsOf($accountId->value)))));
    }

    /**
     * @return list<array{municipalityCode: ?string, country: ?string}>
     */
    private function localitiesIn(AccountId $accountId): array
    {
        $present = array_filter($this->database->campaignsFactsOf($accountId->value), static fn (object $fact): bool => $fact instanceof OrganizationFact && $fact->present);

        return array_values(array_map(self::localityIn(...), $present));
    }

    private function sourcesOf(AccountId $accountId, OrganizationId $organization): OrganizationTagSources
    {
        $tagging = $this->database->tagging($accountId->value, Holder::organization($organization));
        $fact = array_find($this->database->campaignsFactsOf($accountId->value), static fn (object $fact): bool => $fact instanceof OrganizationFact && $fact->id->equals($organization));

        return new OrganizationTagSources(
            $organization->value,
            null === $tagging ? [] : self::tagsOf($tagging),
            $fact instanceof OrganizationFact ? self::localityIn($fact) : null,
            $this->database->campaignsStatus($accountId->value, Holder::organization($organization))?->value,
        );
    }

    /**
     * @return array{municipalityCode: ?string, country: ?string}
     */
    private static function localityIn(OrganizationFact $fact): array
    {
        return ['municipalityCode' => $fact->locality->municipalityCode, 'country' => $fact->locality->country];
    }

    /**
     * @return list<string>
     */
    private static function tagsOf(Tagging $tagging): array
    {
        return array_map(static fn (Tag $tag): string => (string) $tag, StateOf::the($tagging)->listOf('tags', Tag::class));
    }
}
