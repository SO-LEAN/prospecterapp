<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Port;

use Prospecter\Core\Campaigns\Domain\Model\ContactTags;
use Prospecter\Core\Campaigns\Domain\Model\InheritedTag;
use Prospecter\Core\Campaigns\Domain\Model\Locality;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Model\Reach;
use Prospecter\Core\Campaigns\Domain\Model\Tag;

final readonly class ContactTagSources
{
    /**
     * @param list<string>                                                       $own            its tags' names, without their `#`
     * @param array<string, list<string>>                                        $byOrganization the tag names of each organization that names it,
     *                                                                                           by organization id
     * @param array{email: bool, phone: bool, mobile: bool, linkedIn: bool}|null $reach          null without a fact about it
     * @param array<string, array{municipalityCode: ?string, country: ?string}>  $localities     where each organization that
     *                                                                                           names it is, by organization id
     * @param string|null                                                        $status         a value of `ProspectingStatus`, null
     *                                                                                           when none is kept: never contacted
     */
    public function __construct(
        public string $contactId,
        public array $own,
        public array $byOrganization,
        public ?array $reach,
        public array $localities,
        public ?string $status = null,
    ) {
    }

    #[\NoDiscard]
    public function tags(): ContactTags
    {
        return ContactTags::of(self::tagsNamed($this->own), array_map(self::tagsNamed(...), $this->byOrganization), $this->reached(), $this->located())
            ->withStatus(ProspectingStatus::from($this->status ?? ProspectingStatus::NeverContacted->value));
    }

    /** @return list<string> written with their `#`, sorted by name */
    #[\NoDiscard]
    public function ownTags(): array
    {
        return self::written($this->tags()->own);
    }

    /** @return list<array{name: string, from: list<string>, geographic: bool}> */
    #[\NoDiscard]
    public function inheritedTags(): array
    {
        return array_map(static fn (InheritedTag $inherited): array => [
            'name' => (string) $inherited->tag,
            'from' => array_map(static fn (OrganizationId $organization): string => $organization->value, $inherited->from),
            'geographic' => $inherited->geographic,
        ], $this->tags()->inherited);
    }

    /** @return list<string> */
    #[\NoDiscard]
    public function automaticTags(): array
    {
        return self::written($this->tags()->automatic);
    }

    #[\NoDiscard]
    public function waitsToBeAttached(): bool
    {
        return $this->tags()->waitsToBeAttached();
    }

    /**
     * @param list<Tag> $tags
     *
     * @return list<string>
     */
    private static function written(array $tags): array
    {
        return array_map(strval(...), $tags);
    }

    /** @return array<string, list<Tag>> by organization id */
    private function located(): array
    {
        return array_map(static fn (array $locality): array => Locality::read($locality)->geographicTags(), $this->localities);
    }

    private function reached(): Reach
    {
        return null === $this->reach
            ? Reach::none()
            : new Reach($this->reach['email'], $this->reach['phone'], $this->reach['mobile'], $this->reach['linkedIn']);
    }

    /**
     * @param list<string> $names
     *
     * @return list<Tag>
     */
    private static function tagsNamed(array $names): array
    {
        return array_map(static fn (string $name): Tag => Tag::written(Tag::MARK.$name), $names);
    }
}
