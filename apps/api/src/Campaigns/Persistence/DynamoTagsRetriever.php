<?php

declare(strict_types=1);

namespace App\Campaigns\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Campaigns\Application\Port\OrganizationTagSources;
use Prospecter\Core\Campaigns\Application\Port\TagsRetriever;
use Prospecter\Core\Campaigns\Application\Tagging\SuggestedTags;
use Prospecter\Core\Campaigns\Domain\Model\HolderKind;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Model\Tag;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the tags put by hand from the items of `DynamoTaggingRepository`, without restoring them (ADR 0088). It reads
 * organizations' tags by their keys in one `BatchGetItem`, or all of an account's tags by reading its partition at
 * once. It reads where the organizations are from their facts' items (`DynamoFactRepository`, ADR 0142).
 */
final readonly class DynamoTagsRetriever implements TagsRetriever
{
    public function __construct(#[Target] private Table $campaignsTable)
    {
    }

    /**
     * @param list<OrganizationId> $organizations
     */
    public function sourcesOfOrganizations(AccountId $accountId, array $organizations): array
    {
        $account = CampaignsKeys::account($accountId->value);
        $keys = [
            ...array_map(static fn (OrganizationId $organization): array => [$account, CampaignsKeys::tagging(HolderKind::Organization->value, $organization->value)], $organizations),
            ...array_map(static fn (OrganizationId $organization): array => [$account, CampaignsKeys::organizationFact($organization->value)], $organizations),
        ];
        $tags = [];
        $localities = [];

        foreach ($this->campaignsTable->items($keys) as $item) {
            if (isset($item['tagging'])) {
                $tagging = Typed::document($item['tagging']);
                $tags[Typed::string($tagging['holderId'])] = self::marked(Typed::strings($tagging['tags']));
            } else {
                $localities[CampaignsKeys::organizationOfFact(Typed::string($item['SK']))] = OrganizationFactItem::localityIn($item);
            }
        }

        return array_map(static fn (OrganizationId $organization): OrganizationTagSources => new OrganizationTagSources($organization->value, $tags[$organization->value] ?? [], $localities[$organization->value] ?? null), $organizations);
    }

    public function suggestedIn(AccountId $accountId): SuggestedTags
    {
        return new SuggestedTags($this->carriedIn($accountId), $this->localitiesIn($accountId));
    }

    /**
     * @return list<string> every tag that the account's organizations and contacts carry, once each
     */
    private function carriedIn(AccountId $accountId): array
    {
        $taggings = Typed::documents(array_column($this->campaignsTable->queryBetween(CampaignsKeys::account($accountId->value), null, ...CampaignsKeys::taggings()), 'tagging'));

        return array_values(array_unique(self::marked(array_merge([], ...array_map(static fn (array $tagging): array => Typed::strings($tagging['tags']), $taggings)))));
    }

    /**
     * @return list<array{municipalityCode: ?string, country: ?string}> where each organization the account prospects is
     */
    private function localitiesIn(AccountId $accountId): array
    {
        $facts = $this->campaignsTable->queryBetween(CampaignsKeys::account($accountId->value), null, ...CampaignsKeys::organizationFacts());

        return array_values(array_map(OrganizationFactItem::localityIn(...), array_filter($facts, static fn (array $fact): bool => (bool) $fact['present'])));
    }

    /**
     * @param list<string> $names
     *
     * @return list<string>
     */
    private static function marked(array $names): array
    {
        return array_map(static fn (string $name): string => Tag::MARK.$name, $names);
    }
}
