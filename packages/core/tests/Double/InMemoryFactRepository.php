<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Reporting\Domain\Model\Fact;
use Prospecter\Core\Reporting\Domain\Model\FiguresChange;
use Prospecter\Core\Reporting\Domain\Repository\FactRepository;

/**
 * Each version's facts over the InMemoryDatabase, and the figures they make. Each figure is a counter that a change
 * is added to, as DynamoDB adds to a number. Within a fiber, a read yields once it has read. So the scenarios
 * interleave two recordings, as two invocations of the worker may.
 */
final readonly class InMemoryFactRepository implements FactRepository
{
    public const string ACTIVE_ORGANIZATIONS = 'activeOrganizations';
    public const string LOCATED_ORGANIZATIONS = 'locatedOrganizations';
    public const string CONTACTS = 'contacts';
    public const string EXCHANGES = 'exchanges';
    public const string LOCATED_IN_THE_REGION = 'located#';
    public const string EXCHANGES_OF_THE_MONTH = 'exchanges#';
    public const string WON_OPPORTUNITIES = 'wonOpportunities';
    public const string LOST_OPPORTUNITIES = 'lostOpportunities';
    public const string LOST_FOR_THE_REASON = 'lost#';
    public const string SECONDS_IN_THE_STAGE = 'seconds#';
    public const string PASSAGES_IN_THE_STAGE = 'passages#';

    public function __construct(private InMemoryDatabase $database)
    {
    }

    public static function exchangesOf(string $month): string
    {
        return self::EXCHANGES_OF_THE_MONTH.$month;
    }

    public function find(int $version, Fact $about): ?Fact
    {
        $known = $this->database->fact($version, self::aggregateOf($about));

        if (null !== \Fiber::getCurrent()) {
            \Fiber::suspend();
        }

        return $known;
    }

    /**
     * @throws \RuntimeException when the version no longer keeps the replaced fact, as the adapter's condition refuses it
     */
    public function record(int $version, Fact $fact, ?Fact $replaced, FiguresChange $change): void
    {
        if ($this->database->fact($version, self::aggregateOf($fact)) != $replaced) {
            throw new \RuntimeException(sprintf('The fact of %s changed since it was read', self::aggregateOf($fact)));
        }

        $this->database->storeFact($version, self::aggregateOf($fact), $fact);

        foreach ($this->figuresChangedBy($change) as $name => $difference) {
            $this->database->addToFigure($version, $fact->accountId->value, $name, $difference);
        }
    }

    private static function aggregateOf(Fact $fact): string
    {
        return $fact::class.'#'.$fact->id->value;
    }

    /**
     * @return array<string, int>
     */
    private function figuresChangedBy(FiguresChange $change): array
    {
        $months = [];

        foreach ($change->exchangesByMonth as $month => $difference) {
            $months[self::exchangesOf($month)] = $difference;
        }

        $regions = [];

        foreach ($change->locatedByRegion as $region => $difference) {
            $regions[self::LOCATED_IN_THE_REGION.$region] = $difference;
        }

        return [
            self::ACTIVE_ORGANIZATIONS => $change->activeOrganizations,
            self::LOCATED_ORGANIZATIONS => $change->locatedOrganizations,
            self::CONTACTS => $change->contacts,
            self::EXCHANGES => $change->exchanges,
            ...$months,
            ...$regions,
            self::WON_OPPORTUNITIES => $change->wonOpportunities,
            self::LOST_OPPORTUNITIES => $change->lostOpportunities,
            ...self::prefixed(self::LOST_FOR_THE_REASON, $change->lossReasons),
            ...self::prefixed(self::SECONDS_IN_THE_STAGE, $change->secondsByStage),
            ...self::prefixed(self::PASSAGES_IN_THE_STAGE, $change->passagesByStage),
        ];
    }

    /**
     * @param array<string, int> $figures
     *
     * @return array<string, int> the figures, each name after the prefix
     */
    private static function prefixed(string $prefix, array $figures): array
    {
        $prefixed = [];

        foreach ($figures as $name => $difference) {
            $prefixed[$prefix.$name] = $difference;
        }

        return $prefixed;
    }
}
