<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Port;

use Prospecter\Core\Campaigns\Domain\Model\Locality;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Model\Tag;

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

    /** @return list<Tag> */
    #[\NoDiscard]
    public function carried(): array
    {
        return [...array_map(Tag::written(...), $this->tags), ...Locality::read($this->locality)->geographicTags(), $this->status()->tag()];
    }

    /** @return list<string> */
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
