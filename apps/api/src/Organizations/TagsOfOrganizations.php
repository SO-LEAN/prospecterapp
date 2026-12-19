<?php

declare(strict_types=1);

namespace App\Organizations;

use App\Organizations\Resource\TagsOfOrganizationResource;
use Prospecter\Core\Campaigns\Application\Tagging\ViewOrganizationTags\KeptOrganizationTags;
use Prospecter\Core\Campaigns\Application\Tagging\ViewOrganizationTags\OrganizationTagsResponse;
use Prospecter\Core\Campaigns\Application\Tagging\ViewOrganizationTags\ViewOrganizationTags;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/** Reads the tags organizations carry in Campaigns, in one batch: those put by hand and the automatic ones (ADR 0142). */
final readonly class TagsOfOrganizations
{
    public function __construct(#[Target] private QueryHandler $viewOrganizationTags)
    {
    }

    /**
     * @param list<string> $organizationIds
     *
     * @return array<string, TagsOfOrganizationResource> by organization id
     */
    public function read(string $reader, array $organizationIds): array
    {
        $kept = new KeptOrganizationTags();
        $this->viewOrganizationTags->__invoke(new ViewOrganizationTags($reader, $organizationIds), $kept);

        return array_column(array_map(static fn (OrganizationTagsResponse $organization): array => [$organization->organizationId, new TagsOfOrganizationResource($organization->tags, $organization->automatic)], $kept->organizations), 1, 0);
    }
}
