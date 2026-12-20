<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging;

use Prospecter\Core\Campaigns\Domain\Model\Locality;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Model\Reach;
use Prospecter\Core\Campaigns\Domain\Rule\PredefinedTags;

/**
 * The tags proposed to an account (ADR 0138), all written with their `#`, from the tags its organizations and contacts
 * carry and from where its organizations are. The predefined tags come first, by family, in their order. The account's
 * tags that are not predefined come next, sorted by name. The automatic tags are listed apart, to search the contacts
 * by and never put by hand. They are the tags for how a contact is reached, then the tags of a contact's statuses, then
 * the tags for where its organizations are, sorted by name (ADR 0142). The tags for where its organizations are also
 * come alone. The automatic tags to search the organizations by are the tags of an organization's statuses, then the
 * tags for where they are.
 */
final readonly class SuggestedTags
{
    /**
     * @param list<string>                                             $carried    every tag the account's organizations and
     *                                                                             contacts carry, once each
     * @param list<array{municipalityCode: ?string, country: ?string}> $localities where each organization the account
     *                                                                             prospects is
     */
    public function __construct(
        private array $carried,
        private array $localities,
    ) {
    }

    /**
     * @return array<string, list<string>> by family: `organizationType`, `relationship`, `technology`
     */
    #[\NoDiscard]
    public function predefined(): array
    {
        return PredefinedTags::byFamily();
    }

    /**
     * @return list<string>
     */
    #[\NoDiscard]
    public function own(): array
    {
        $own = array_values(array_filter($this->carried, static fn (string $tag): bool => !PredefinedTags::include($tag)));
        sort($own);

        return $own;
    }

    /**
     * @return list<string> the tags for how a contact is reached, then the tags of its statuses, then the geographic tags
     */
    #[\NoDiscard]
    public function automatic(): array
    {
        return [...array_map(strval(...), [...Reach::everyAutomaticTag(), ...ProspectingStatus::everyTagOfAContact()]), ...$this->geographic()];
    }

    /**
     * @return list<string> the tags for where its organizations are, once each, sorted by name
     */
    #[\NoDiscard]
    public function geographic(): array
    {
        $carried = [];

        foreach ($this->localities as $locality) {
            foreach (Locality::read($locality)->geographicTags() as $tag) {
                $carried[(string) $tag] = true;
            }
        }

        $tags = array_map(strval(...), array_keys($carried));
        sort($tags);

        return $tags;
    }

    /**
     * @return list<string> the automatic tags to search the organizations by
     */
    #[\NoDiscard]
    public function ofOrganizations(): array
    {
        return [...array_map(strval(...), ProspectingStatus::everyTag()), ...$this->geographic()];
    }
}
