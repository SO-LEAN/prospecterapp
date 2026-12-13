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
     * @param array<string, int>     $lossReasons      each loss reason's change in lost opportunities, keyed by its code
     * @param array<string, int>     $secondsByStage   each stage's change in the seconds the opportunities spent in it before
     *                                                 they left it, keyed by the stage's code
     * @param array<string, int>     $passagesByStage  each stage's change in the passages that ended, keyed by the stage's code
     */
    public function __construct(
        public int $activeOrganizations = 0,
        public int $locatedOrganizations = 0,
        public int $contacts = 0,
        public int $exchanges = 0,
        public array $exchangesByMonth = [],
        public array $locatedByRegion = [],
        public int $wonOpportunities = 0,
        public int $lostOpportunities = 0,
        public array $lossReasons = [],
        public array $secondsByStage = [],
        public array $passagesByStage = [],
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
            $this->wonOpportunities - $other->wonOpportunities,
            $this->lostOpportunities - $other->lostOpportunities,
            self::differences($this->lossReasons, $other->lossReasons),
            self::differences($this->secondsByStage, $other->secondsByStage),
            self::differences($this->passagesByStage, $other->passagesByStage),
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
