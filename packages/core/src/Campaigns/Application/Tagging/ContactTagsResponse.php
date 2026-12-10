<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging;

use Prospecter\Core\Campaigns\Application\Port\ContactTagSources;
use Prospecter\Core\Campaigns\Domain\Model\InheritedTag;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Model\Tag;

/** The tags a contact carries, written with their `#` (ADR 0141). Each list is sorted by name. */
final readonly class ContactTagsResponse
{
    /**
     * @param list<string>               $own       put on it by hand; only these are taken off
     * @param list<InheritedTagResponse> $inherited from the organizations that name it, put on them by hand or set by
     *                                              where they are; its own tags are left out
     * @param list<string>               $automatic set by Prospecter from how it is reached
     * @param bool                       $toAttach  no organization names it yet, so no campaign keeps it
     */
    public function __construct(
        public string $contactId,
        public array $own,
        public array $inherited,
        public array $automatic,
        public bool $toAttach,
    ) {
    }

    public static function of(ContactTagSources $sources): self
    {
        $tags = $sources->tags();

        return new self(
            $sources->contactId,
            self::written($tags->own),
            array_map(static fn (InheritedTag $inherited): InheritedTagResponse => new InheritedTagResponse((string) $inherited->tag, array_map(static fn (OrganizationId $organization): string => $organization->value, $inherited->from), $inherited->geographic), $tags->inherited),
            self::written($tags->automatic),
            $tags->waitsToBeAttached(),
        );
    }

    /**
     * @param list<Tag> $tags
     *
     * @return list<string>
     */
    private static function written(array $tags): array
    {
        return array_map(static fn (Tag $tag): string => (string) $tag, $tags);
    }
}
