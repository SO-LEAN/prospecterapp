<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Rule;

use Prospecter\Core\Campaigns\Domain\Model\Locality;
use Prospecter\Core\Campaigns\Domain\Model\Tag;
use Prospecter\Core\SharedKernel\Domain\Location\InseeGeography;

/**
 * A municipality's geographic tags (ADR 0142). They are the attraction area of cities of 50,000 inhabitants or more
 * that it belongs to (INSEE zoning AAV 2020), its department and its region, as `InseeGeography` reads them. An
 * address whose country is given and is not French gets none, whatever the geocoder found. A municipality outside a
 * big area, or more recent than the tables, gets only its department and region.
 */
final class GeographicTags
{
    private const string FRENCH_PART = ' (partie française)';

    /** @var array<string, true>|null the areas' and regions' names, read once */
    private static ?array $reserved = null;

    /**
     * @return list<Tag> the city, then the department and the region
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

    /** Whether the name is an area's or a region's. Such a tag is never put by hand. */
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
