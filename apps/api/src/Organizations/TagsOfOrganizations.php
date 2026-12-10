<?php

declare(strict_types=1);

namespace App\Organizations;

use App\Organizations\Resource\TagsOfOrganizationResource;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultOrganizationTags\ConsultOrganizationTags;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultOrganizationTags\KeptOrganizationTags;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultOrganizationTags\OrganizationTagsResponse;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/** Reads the tags organizations carry in Campaigns, in one batch: those put by hand and the automatic ones (ADR 0142). */
final readonly class TagsOfOrganizations
{
    public function __construct(#[Target] private QueryHandler $consultOrganizationTags)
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
        $this->consultOrganizationTags->__invoke(new ConsultOrganizationTags($reader, $organizationIds), $kept);

        return array_column(array_map(static fn (OrganizationTagsResponse $organization): array => [$organization->organizationId, new TagsOfOrganizationResource($organization->tags, $organization->automatic)], $kept->organizations), 1, 0);
    }
}
