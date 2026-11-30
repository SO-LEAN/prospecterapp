<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\SearchOrganizationsByTags;

/** A slice of the organizations that carry every chosen tag, and how many organizations carry them in total. */
final readonly class TaggedOrganizationPage
{
    /**
     * @param list<string> $organizationIds newest first
     * @param string|null  $next            the next slice's cursor, null when this one is the last
     */
    public function __construct(
        public array $organizationIds,
        public int $found,
        public ?string $next,
    ) {
    }
}
