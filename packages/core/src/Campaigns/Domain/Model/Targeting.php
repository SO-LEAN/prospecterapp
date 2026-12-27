<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

use Prospecter\Core\Campaigns\Domain\Exception\InvalidTag;
use Prospecter\Core\Campaigns\Domain\Exception\InvalidTagSelection;

final readonly class Targeting
{
    private function __construct(
        public Channel $channel,
        public TagSelection $chosen,
    ) {
    }

    /**
     * @param list<string> $typed
     *
     * @throws InvalidTag
     * @throws InvalidTagSelection
     */
    public static function by(Channel $channel, array $typed): self
    {
        $targeting = new self($channel, TagSelection::of($typed));
        (void) $targeting->targeted();

        return $targeting;
    }

    /**
     * @throws InvalidTagSelection
     */
    #[\NoDiscard]
    public function targeted(): TagSelection
    {
        return TagSelection::of([...array_map(strval(...), $this->chosen->tags), (string) $this->channel->tag()]);
    }

    #[\NoDiscard]
    public function targets(ContactTags $contact): bool
    {
        return $contact->isTargetedBy($this->targeted());
    }

    /**
     * @param list<string> $typed
     *
     * @throws InvalidTag
     * @throws InvalidTagSelection
     */
    #[\NoDiscard]
    public function searching(array $typed): self
    {
        return self::by($this->channel, $typed);
    }

    #[\NoDiscard]
    public function reaches(ContactTags $contact): bool
    {
        return $contact->carriesAll(TagSelection::of([(string) $this->channel->tag()]));
    }

    #[\NoDiscard]
    public function searchesAs(self $other): bool
    {
        return $this->channel === $other->channel && self::namesOf($this->chosen) === self::namesOf($other->chosen);
    }

    /**
     * @return list<string>
     */
    private static function namesOf(TagSelection $selection): array
    {
        $names = array_map(static fn (Tag $tag): string => $tag->name, $selection->tags);
        sort($names);

        return $names;
    }
}
