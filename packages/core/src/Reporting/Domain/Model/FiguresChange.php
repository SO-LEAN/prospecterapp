<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Model;

/**
 * How much each of an account's figures changes. The change is added to the current figures, so two changes written
 * at the same time both count.
 */
final readonly class FiguresChange
{
    /**
     * @param array<string, int>     $exchangesByMonth each month's change in exchanges, keyed by the month (YYYY-MM)
     * @param array<int|string, int> $locatedByRegion  each region's change in located organizations, keyed by the region's
     *                                                 INSEE code (an int once PHP reads it as a number)
     */
    public function __construct(
        public int $activeOrganizations = 0,
        public int $locatedOrganizations = 0,
        public int $contacts = 0,
        public int $exchanges = 0,
        public array $exchangesByMonth = [],
        public array $locatedByRegion = [],
    ) {
    }

    public static function none(): self
    {
        return new self();
    }

    #[\NoDiscard]
    public function minus(self $other): self
    {
        return new self(
            $this->activeOrganizations - $other->activeOrganizations,
            $this->locatedOrganizations - $other->locatedOrganizations,
            $this->contacts - $other->contacts,
            $this->exchanges - $other->exchanges,
            self::differences($this->exchangesByMonth, $other->exchangesByMonth),
            self::differences($this->locatedByRegion, $other->locatedByRegion),
        );
    }

    /**
     * @template K of array-key
     *
     * @param array<K, int> $figures each key's figure
     * @param array<K, int> $others  each key's figure to subtract
     *
     * @return array<K, int> the keys whose figure changes
     */
    private static function differences(array $figures, array $others): array
    {
        $differences = [];

        foreach (array_keys($figures + $others) as $key) {
            $differences[$key] = ($figures[$key] ?? 0) - ($others[$key] ?? 0);
        }

        return array_filter($differences);
    }
}
