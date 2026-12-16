<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

/**
 * Every tag a contact carries (ADR 0141). Its own tags are put on it by hand. It inherits tags from the organizations
 * that name it. Its automatic tags come from how it is reached. Each list is sorted by tag name. It also carries the
 * tag of its prospecting status, only to be found by it (ADR 0138).
 */
final readonly class ContactTags
{
    /**
     * @param list<Tag>          $own
     * @param list<InheritedTag> $inherited
     * @param list<Tag>          $automatic
     */
    private function __construct(public array $own, public array $inherited, public array $automatic, private bool $named, private ProspectingStatus $status = ProspectingStatus::NeverContacted)
    {
    }

    /**
     * A tag that the contact carries by hand and also inherits is its own, shown once. An inherited tag names every
     * organization it comes from. It is geographic when it comes from where they are, which no one tags by hand.
     *
     * @param list<Tag>                $own
     * @param array<string, list<Tag>> $byOrganization the tags put by hand on each organization that names the
     *                                                 contact, by organization id
     * @param array<string, list<Tag>> $byLocation     the tags for where each of those organizations is, by
     *                                                 organization id
     */
    public static function of(array $own, array $byOrganization, Reach $reach, array $byLocation): self
    {
        return new self(self::sorted($own), self::inheritedBesides($own, $byOrganization, $byLocation), self::sorted($reach->automaticTags()), [] !== $byOrganization);
    }

    /**
     * The same tags, for a contact whose prospecting status Prospecting reported. Without it, the contact was never
     * contacted.
     */
    #[\NoDiscard]
    public function withStatus(ProspectingStatus $status): self
    {
        return clone ($this, ['status' => $status]);
    }

    /**
     * Its own, inherited and automatic tags count alike, and so does its status's tag.
     */
    #[\NoDiscard]
    public function carriesAll(TagSelection $selection): bool
    {
        return $selection->isAllAmong([...$this->own, ...array_map(static fn (InheritedTag $inherited): Tag => $inherited->tag, $this->inherited), ...$this->automatic, $this->status->tag()]);
    }

    /**
     * A campaign targets the contacts that carry all its tags, except a contact to attach, whoever holds them: they are
     * erased unless a member attaches them (ADR 0146).
     */
    #[\NoDiscard]
    public function isTargetedBy(TagSelection $selection): bool
    {
        return !$this->waitsToBeAttached() && $this->carriesAll($selection);
    }

    /**
     * A contact that no organization names waits for a member to attach them (ADR 0146).
     */
    #[\NoDiscard]
    public function waitsToBeAttached(): bool
    {
        return !$this->named;
    }

    /**
     * @param list<Tag>                $own
     * @param array<string, list<Tag>> $byOrganization
     * @param array<string, list<Tag>> $byLocation
     *
     * @return list<InheritedTag>
     */
    private static function inheritedBesides(array $own, array $byOrganization, array $byLocation): array
    {
        $sources = self::sourcesBesides($own, self::joined($byOrganization, $byLocation));
        $located = array_merge([], ...array_values($byLocation));

        return array_map(
            static fn (string $name, array $from): InheritedTag => new InheritedTag(Tag::written(Tag::MARK.$name), $from, array_any($located, static fn (Tag $tag): bool => $tag->name === $name)),
            array_map(strval(...), array_keys($sources)),
            $sources,
        );
    }

    /**
     * @param array<string, list<Tag>> $byOrganization
     * @param array<string, list<Tag>> $byLocation
     *
     * @return array<string, list<Tag>> every tag each organization gives, by organization id
     */
    private static function joined(array $byOrganization, array $byLocation): array
    {
        foreach ($byLocation as $organization => $tags) {
            $byOrganization[$organization] = [...$byOrganization[$organization] ?? [], ...$tags];
        }

        return $byOrganization;
    }

    /**
     * @param list<Tag>                $own
     * @param array<string, list<Tag>> $byOrganization
     *
     * @return array<string, list<OrganizationId>> the organizations each inherited tag comes from, by tag name, both
     *                                             sorted
     */
    private static function sourcesBesides(array $own, array $byOrganization): array
    {
        ksort($byOrganization, SORT_STRING);
        $sources = [];

        foreach ($byOrganization as $organization => $tags) {
            foreach ($tags as $tag) {
                if (!array_any($own, $tag->equals(...))) {
                    $sources[$tag->name][] = new OrganizationId((string) $organization);
                }
            }
        }

        ksort($sources, SORT_STRING);

        return $sources;
    }

    /**
     * @param list<Tag> $tags
     *
     * @return list<Tag>
     */
    private static function sorted(array $tags): array
    {
        usort($tags, static fn (Tag $one, Tag $other): int => strcmp($one->name, $other->name));

        return $tags;
    }
}
