<?php

declare(strict_types=1);

namespace App\Organizations\Resource;

use App\Prospecting\Resource\OrganizationSummaryResource;
use App\Prospecting\Resource\PossibleDuplicateResource;
use App\Shared\Resource\ImageResource;
use App\Shared\Resource\LocationResource;

/** An organization of the list: Prospecting's summary of it, and the tags it carries in Campaigns. */
final readonly class OrganizationInListResource
{
    /**
     * @param list<PossibleDuplicateResource> $possibleDuplicates the account's organizations that it resembles
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $postalCode,
        public ?string $city,
        public ?string $country,
        public ?LocationResource $location,
        public ?ImageResource $logo,
        public array $possibleDuplicates,
        public TagsOfOrganizationResource $tags,
    ) {
    }

    public static function of(OrganizationSummaryResource $summary, TagsOfOrganizationResource $tags): self
    {
        return new self($summary->id, $summary->name, $summary->postalCode, $summary->city, $summary->country, $summary->location, $summary->logo, $summary->possibleDuplicates, $tags);
    }
}
