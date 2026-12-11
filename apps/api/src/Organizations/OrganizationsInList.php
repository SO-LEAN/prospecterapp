<?php

declare(strict_types=1);

namespace App\Organizations;

use App\Organizations\Resource\FoundContactResource;
use App\Organizations\Resource\OrganizationInListResource;
use App\Organizations\Resource\TagsOfOrganizationResource;
use App\Prospecting\Resource\OrganizationSummaryResource;

/**
 * A part of the compositions that show organizations in a list (ADR 0217). Prospecting sums them up, and Campaigns
 * gives the tags each one carries, in one batch, joined by the organizations' ids.
 */
final readonly class OrganizationsInList
{
    public function __construct(private TagsOfOrganizations $tagsOfOrganizations)
    {
    }

    /**
     * @param list<OrganizationSummaryResource>         $summaries
     * @param array<string, list<FoundContactResource>> $contactsFound the contacts a search found, by organization id
     *
     * @return list<OrganizationInListResource> in the summaries' order
     */
    public function of(string $reader, array $summaries, array $contactsFound = []): array
    {
        $tags = $this->tagsOfOrganizations->read($reader, array_map(static fn (OrganizationSummaryResource $summary): string => $summary->id, $summaries));

        return array_map(static fn (OrganizationSummaryResource $summary): OrganizationInListResource => OrganizationInListResource::of($summary, $tags[$summary->id] ?? TagsOfOrganizationResource::none(), $contactsFound[$summary->id] ?? []), $summaries);
    }
}
