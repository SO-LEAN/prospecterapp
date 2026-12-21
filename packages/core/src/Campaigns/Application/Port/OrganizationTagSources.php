<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Port;

use Prospecter\Core\Campaigns\Domain\Model\Locality;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Model\Tag;

/**
 * What an organization's tags are derived from, as the table keeps it: its tagging, where its fact says it is, and its
 * prospecting status that Prospecting reported.
 */
final readonly class OrganizationTagSources
{
    /**
     * @param list<string>                                            $tags     put by hand, written with their `#`, sorted
     *                                                                          by name
     * @param array{municipalityCode: ?string, country: ?string}|null $locality null without a fact about it
     * @param string|null                                             $status   a value of `ProspectingStatus`, null when
     *                                                                          none is kept: never contacted
     */
    public function __construct(
        public string $organizationId,
        public array $tags,
        public ?array $locality,
        public ?string $status = null,
    ) {
    }

    /**
     * @return list<Tag> the tags put by hand, then the tags for where it is, then the tag of its status, only to be
     *                   found by it (ADR 0138)
     */
    #[\NoDiscard]
    public function carried(): array
    {
        return [...array_map(Tag::written(...), $this->tags), ...Locality::read($this->locality)->geographicTags(), $this->status()->tag()];
    }

    /**
     * @return list<string> set by Prospecter from where it is, written with their `#`: the big city, then its
     *                      department and its region (ADR 0142)
     */
    #[\NoDiscard]
    public function geographicTags(): array
    {
        return array_map(strval(...), Locality::read($this->locality)->geographicTags());
    }

    private function status(): ProspectingStatus
    {
        return ProspectingStatus::from($this->status ?? ProspectingStatus::NeverContacted->value);
    }
}
