<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Rule;

use Prospecter\Core\Campaigns\Domain\Model\Locality;
use Prospecter\Core\Campaigns\Domain\Model\Tag;
use Prospecter\Core\SharedKernel\Domain\Location\InseeGeography;

final class GeographicTags
{
    private const string FRENCH_PART = ' (partie française)';

    /** @var array<string, true>|null */
    private static ?array $reserved = null;

    /**
     * @return list<Tag>
     */
    public static function of(Locality $locality): array
    {
        $municipality = InseeGeography::municipality($locality->municipalityCode, $locality->country);

        return null === $municipality ? [] : [
            ...(null === $municipality->area ? [] : [self::areaTag($municipality->area)]),
            Tag::written(Tag::MARK.$municipality->department),
            self::regionTag($municipality->region->name),
        ];
    }

    #[\NoDiscard]
    public static function reserve(string $name): bool
    {
        self::$reserved ??= array_fill_keys(array_map(
            static fn (Tag $tag): string => $tag->name,
            [...array_map(self::areaTag(...), InseeGeography::areas()), ...array_map(self::regionTag(...), InseeGeography::regions())],
        ), true);

        return isset(self::$reserved[$name]);
    }

    private static function areaTag(string $label): Tag
    {
        return Tag::written(Tag::MARK.str_replace(self::FRENCH_PART, '', $label));
    }

    private static function regionTag(string $name): Tag
    {
        return Tag::written(Tag::MARK.$name);
    }
}
