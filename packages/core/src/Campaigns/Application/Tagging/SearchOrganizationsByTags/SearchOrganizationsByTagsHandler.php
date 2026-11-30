<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\SearchOrganizationsByTags;

use Prospecter\Core\Campaigns\Application\Port\OrganizationTagSources;
use Prospecter\Core\Campaigns\Application\Port\TaggedOrganizationsRetriever;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Model\TagSelection;
use Prospecter\Core\Campaigns\Domain\Port\Taggers;
use Prospecter\Core\Campaigns\Domain\Service\TaggableHolders;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The organizations the member's account prospects that carry every chosen tag, put by hand or set by where they are
 * (ADR 0142). Every prospector searches them, because tags are not personal data. An organization that Prospecting no
 * longer counts as prospected is left out, even before the reaction to it forgets its tags.
 */
final readonly class SearchOrganizationsByTagsHandler implements QueryHandler
{
    public function __construct(
        private TaggedOrganizationsRetriever $taggedOrganizationsRetriever,
        private Taggers $taggers,
        private TaggableHolders $holders,
    ) {
    }

    public function __invoke(SearchOrganizationsByTags $query, SearchOrganizationsByTagsOutput $output): void
    {
        $selection = TagSelection::of($query->tags);
        $accountId = $this->taggers->accountOf(new MemberId($query->memberId));
        $carrying = array_filter($this->taggedOrganizationsRetriever->sourcesOfEveryOrganization($accountId), static fn (OrganizationTagSources $organization): bool => $selection->isAllAmong($organization->carried()));

        $output->present(self::sliceOf($this->stillProspected(array_column($carrying, 'organizationId'), $accountId), $query->after, $query->max));
    }

    /**
     * @param list<string> $organizationIds
     *
     * @return list<string>
     */
    private function stillProspected(array $organizationIds, AccountId $accountId): array
    {
        $prospected = $this->holders->prospectedAmong($accountId, array_map(static fn (string $id): OrganizationId => new OrganizationId($id), $organizationIds));

        return array_map(static fn (OrganizationId $organization): string => $organization->value, $prospected);
    }

    /**
     * @param list<string> $organizationIds
     */
    private static function sliceOf(array $organizationIds, ?string $after, int $max): TaggedOrganizationPage
    {
        rsort($organizationIds, SORT_STRING);
        $remaining = array_values(array_filter($organizationIds, static fn (string $organizationId): bool => null === $after || strcmp($organizationId, $after) < 0));
        $slice = array_slice($remaining, 0, $max);

        return new TaggedOrganizationPage($slice, count($organizationIds), count($remaining) > $max ? array_last($slice) : null);
    }
}
