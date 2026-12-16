<?php

declare(strict_types=1);

namespace App\Campaigns\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Campaigns\Application\Port\OrganizationTagSources;
use Prospecter\Core\Campaigns\Application\Port\TaggedOrganizationsRetriever;
use Prospecter\Core\Campaigns\Domain\Model\HolderKind;
use Prospecter\Core\Campaigns\Domain\Model\Tag;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads what each of an account's organizations derives its tags from, in the items of `DynamoFactRepository` and
 * `DynamoTaggingRepository`, without restoring them (ADR 0088, 0141). It makes three `Query` calls on the account's
 * partition: the organizations' facts, which say whether each is prospected and where it is (ADR 0142), the taggings,
 * keeping those on organizations, then the organizations' statuses (ADR 0138).
 */
final readonly class DynamoTaggedOrganizationsRetriever implements TaggedOrganizationsRetriever
{
    public function __construct(#[Target] private Table $campaignsTable)
    {
    }

    /**
     * @return list<OrganizationTagSources>
     */
    public function sourcesOfEveryOrganization(AccountId $accountId): array
    {
        $account = CampaignsKeys::account($accountId->value);
        $prospected = array_filter($this->campaignsTable->queryBetween($account, null, ...CampaignsKeys::organizationFacts()), static fn (array $fact): bool => (bool) $fact['present']);
        $tags = $this->tagsIn($account);
        $statuses = StatusItems::of($this->campaignsTable, $account, HolderKind::Organization);

        return array_values(array_map(static function (array $fact) use ($tags, $statuses): OrganizationTagSources {
            $organization = CampaignsKeys::organizationOfFact(Typed::string($fact['SK']));

            return new OrganizationTagSources($organization, $tags[$organization] ?? [], OrganizationFactItem::localityIn($fact), $statuses[$organization] ?? null);
        }, $prospected));
    }

    /**
     * @return array<string, list<string>> the tags put by hand on each holder, written with their `#`, by holder id
     */
    private function tagsIn(string $account): array
    {
        $tags = [];

        foreach (Typed::documents(array_column($this->campaignsTable->queryBetween($account, null, ...CampaignsKeys::taggings()), 'tagging')) as $tagging) {
            $tags[Typed::string($tagging['holderId'])] = array_map(static fn (string $name): string => Tag::MARK.$name, Typed::strings($tagging['tags']));
        }

        return $tags;
    }
}
