<?php

declare(strict_types=1);

namespace App\Consistency;

use App\Prospecting\Persistence\ExchangeDocument;
use App\Reporting\Persistence\ReportingKeys;
use App\Shared\Persistence\Documents;
use App\Shared\Typed;

/**
 * Counts each account's figures again from the Accounts, PersonalData and Prospecting tables, and compares them with
 * the figures that Reporting keeps in its active version. The figures are the account's organizations, those placed on
 * the map, its contacts, and its exchanges that took place, done or missed, overall and by month. It leaves out the
 * located organizations by region: Reporting derives a region through the core's INSEE geography, which an adapter
 * outside the ports does not use (ADR 0035, 0244). It also leaves out the opportunities' figures, which Reporting
 * derives from each stage's passages. A rebuild counts them again.
 */
final readonly class FiguresAgainstTheTables
{
    private const string ACTIVE_ORGANIZATIONS = 'activeOrganizations';
    private const string LOCATED_ORGANIZATIONS = 'locatedOrganizations';
    private const string CONTACTS = 'contacts';
    /** A month as Reporting counts it, from a moment stored in UTC. */
    private const string MONTH = 'Y-m';
    private const array FIGURES_OF_THE_TOTAL = [self::ACTIVE_ORGANIZATIONS, self::LOCATED_ORGANIZATIONS, self::CONTACTS, ReportingKeys::EXCHANGES];

    public function __construct(private ContextTables $tables)
    {
    }

    /**
     * @param list<string> $accountIds
     *
     * @return list<Discrepancy>
     */
    public function discrepanciesAmong(array $accountIds): array
    {
        return array_merge(...array_map($this->discrepanciesOf(...), $accountIds));
    }

    /**
     * @return list<Discrepancy>
     */
    private function discrepanciesOf(string $accountId): array
    {
        $counted = $this->countedInTheTables($accountId);
        $reported = $this->reportedBy($accountId);
        $discrepancies = [];

        foreach (array_keys($counted + $reported) as $figure) {
            if (($counted[$figure] ?? 0) !== ($reported[$figure] ?? 0)) {
                $discrepancies[] = new Discrepancy($accountId, $figure, sprintf('Reporting counts %d, the tables %d', $reported[$figure] ?? 0, $counted[$figure] ?? 0), Correction::RebuildTheFigures);
            }
        }

        return $discrepancies;
    }

    /**
     * @return array<string, int> by figure
     */
    private function countedInTheTables(string $accountId): array
    {
        $organizations = $this->tables->organizationsOf($accountId);
        $heldExchanges = array_filter($this->tables->exchangesOf($accountId), ExchangeDocument::tookPlace(...));

        return [
            self::ACTIVE_ORGANIZATIONS => $this->tables->countOrganizationsOf($accountId),
            self::LOCATED_ORGANIZATIONS => count(array_filter($organizations, static fn (array $organization): bool => null !== $organization['geoPoint'])),
            self::CONTACTS => $this->tables->countContactsOf($accountId),
            ReportingKeys::EXCHANGES => count($heldExchanges),
            ...self::exchangesByMonth($heldExchanges),
        ];
    }

    /**
     * @param array<array<string, mixed>> $exchanges their documents
     *
     * @return array<string, int> by a month's figure
     */
    private static function exchangesByMonth(array $exchanges): array
    {
        $months = array_map(static fn (array $exchange): string => Documents::momentOf(Typed::string(Typed::document($exchange['facts'])['occurredAt']))->format(self::MONTH), $exchanges);
        $exchangesByMonth = array_count_values($months);

        return array_combine(array_map(self::figureOfTheMonth(...), array_keys($exchangesByMonth)), $exchangesByMonth);
    }

    /**
     * @return array<string, int> by figure, none before the first rebuild
     */
    private function reportedBy(string $accountId): array
    {
        $reported = [];

        foreach ($this->tables->figuresReportedFor($accountId) as $item) {
            $sortKey = Typed::string($item['SK']);

            $reported += match (true) {
                ReportingKeys::TOTAL === $sortKey => array_map(Typed::int(...), array_intersect_key($item, array_flip(self::FIGURES_OF_THE_TOTAL))),
                str_starts_with($sortKey, ReportingKeys::MONTH) => [self::figureOfTheMonth(substr($sortKey, strlen(ReportingKeys::MONTH))) => Typed::int($item[ReportingKeys::EXCHANGES])],
                default => [],
            };
        }

        return $reported;
    }

    private static function figureOfTheMonth(string $month): string
    {
        return sprintf('%s of %s', ReportingKeys::EXCHANGES, $month);
    }
}
