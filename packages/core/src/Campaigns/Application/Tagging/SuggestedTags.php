<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging;

use Prospecter\Core\Campaigns\Domain\Model\Locality;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Model\Reach;
use Prospecter\Core\Campaigns\Domain\Rule\PredefinedTags;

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
     * @return list<string>
     */
    #[\NoDiscard]
    public function automatic(): array
    {
        return [...array_map(strval(...), [...Reach::everyAutomaticTag(), ...ProspectingStatus::everyTagOfAContact()]), ...$this->geographic()];
    }

    /**
     * @return list<string> once each, sorted by name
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
     * @return list<string>
     */
    #[\NoDiscard]
    public function ofOrganizations(): array
    {
        return [...array_map(strval(...), ProspectingStatus::everyTag()), ...$this->geographic()];
    }
}
