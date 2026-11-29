<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Port;

/** What an organization's tags are derived from, as the table keeps it: its tagging, and where its fact says it is. */
final readonly class OrganizationTagSources
{
    /**
     * @param list<string>                                            $tags     put by hand, written with their `#`, sorted
     *                                                                          by name
     * @param array{municipalityCode: ?string, country: ?string}|null $locality null without a fact about it
     */
    public function __construct(
        public string $organizationId,
        public array $tags,
        public ?array $locality,
    ) {
    }
}
