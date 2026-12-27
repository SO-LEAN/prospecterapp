<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Model;

final readonly class FiguresChange
{
    /**
     * @param array<string, int>     $exchangesByMonth
     * @param array<int|string, int> $locatedByRegion  PHP turns a numeric INSEE code key into an int
     * @param array<string, int>     $lossReasons
     * @param array<string, int>     $secondsByStage
     * @param array<string, int>     $passagesByStage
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
     * @param array<K, int> $figures
     * @param array<K, int> $others
     *
     * @return array<K, int>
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
