<?php

declare(strict_types=1);

namespace App\Reporting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Persistence\Write;
use App\Shared\Typed;
use Prospecter\Core\Reporting\Domain\Model\ContactFact;
use Prospecter\Core\Reporting\Domain\Model\ContactId;
use Prospecter\Core\Reporting\Domain\Model\ExchangeFact;
use Prospecter\Core\Reporting\Domain\Model\ExchangeId;
use Prospecter\Core\Reporting\Domain\Model\Fact;
use Prospecter\Core\Reporting\Domain\Model\FiguresChange;
use Prospecter\Core\Reporting\Domain\Model\Month;
use Prospecter\Core\Reporting\Domain\Model\OpportunityFact;
use Prospecter\Core\Reporting\Domain\Model\OpportunityId;
use Prospecter\Core\Reporting\Domain\Model\OrganizationFact;
use Prospecter\Core\Reporting\Domain\Model\OrganizationId;
use Prospecter\Core\Reporting\Domain\Model\StagePassage;
use Prospecter\Core\Reporting\Domain\Repository\FactRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class DynamoFactRepository implements FactRepository
{
    private const string NEW_FACT = 'attribute_not_exists(SK)';
    private const string FACT_KEPT = 'revision = :revision AND present = :present';
    private const string TERMINAL_KEPT_FOR = '+15 days';

    public function __construct(#[Target] private Table $reportingTable, private ClockInterface $clock)
    {
    }

    public function find(int $version, Fact $about): ?Fact
    {
        $item = $this->reportingTable->item(ReportingKeys::facts($version, $about->accountId->value), ReportingKeys::fact($about));

        return null === $item ? null : self::factOf($about, $item);
    }

    public function record(int $version, Fact $fact, ?Fact $replaced, FiguresChange $change): void
    {
        $this->reportingTable->transact([$this->factWrite($version, $fact, $replaced), ...$this->figuresWrites($version, $fact, $change)]);
    }

    private function factWrite(int $version, Fact $fact, ?Fact $replaced): Write
    {
        $item = ['PK' => ReportingKeys::facts($version, $fact->accountId->value), 'SK' => ReportingKeys::fact($fact)] + [
            'revision' => $fact->revision,
            'present' => $fact->present,
            ...self::attributesOf($fact),
            ...($fact->present ? [] : ['expiresAt' => $this->clock->now()->modify(self::TERMINAL_KEPT_FOR)->getTimestamp()]),
        ];

        return null === $replaced
            ? $this->reportingTable->replacing($item, self::NEW_FACT)
            : $this->reportingTable->replacing($item, self::FACT_KEPT, [':revision' => $replaced->revision, ':present' => $replaced->present]);
    }

    /**
     * @return list<Write>
     */
    private function figuresWrites(int $version, Fact $fact, FiguresChange $change): array
    {
        $figures = ReportingKeys::figures($version, $fact->accountId->value);
        $total = array_filter([
            'activeOrganizations' => $change->activeOrganizations,
            'locatedOrganizations' => $change->locatedOrganizations,
            'contacts' => $change->contacts,
            ReportingKeys::EXCHANGES => $change->exchanges,
            ReportingKeys::WON_OPPORTUNITIES => $change->wonOpportunities,
            ReportingKeys::LOST_OPPORTUNITIES => $change->lostOpportunities,
        ]);
        $writes = [] === $total ? [] : [$this->reportingTable->adding($figures, ReportingKeys::TOTAL, $total)];

        foreach (array_filter($change->exchangesByMonth) as $month => $difference) {
            $writes[] = $this->reportingTable->adding($figures, ReportingKeys::month(new Month($month)), [ReportingKeys::EXCHANGES => $difference]);
        }

        foreach (array_filter($change->locatedByRegion) as $region => $difference) {
            $writes[] = $this->reportingTable->adding($figures, ReportingKeys::region((string) $region), [ReportingKeys::ORGANIZATIONS => $difference]);
        }

        foreach (array_filter($change->lossReasons) as $reason => $difference) {
            $writes[] = $this->reportingTable->adding($figures, ReportingKeys::lossReason((string) $reason), [ReportingKeys::OPPORTUNITIES => $difference]);
        }

        foreach (self::stagesChanged($change) as $stage) {
            $writes[] = $this->reportingTable->adding($figures, ReportingKeys::stage($stage), [ReportingKeys::SECONDS => $change->secondsByStage[$stage] ?? 0, ReportingKeys::PASSAGES => $change->passagesByStage[$stage] ?? 0]);
        }

        return $writes;
    }

    /**
     * @return list<string>
     */
    private static function stagesChanged(FiguresChange $change): array
    {
        return array_map(strval(...), array_keys(array_filter($change->secondsByStage) + array_filter($change->passagesByStage)));
    }

    /**
     * @return array<string, mixed>
     */
    private static function attributesOf(Fact $fact): array
    {
        return match (true) {
            $fact instanceof OrganizationFact => ['located' => $fact->located, 'region' => $fact->region],
            $fact instanceof ExchangeFact => ['held' => $fact->held, 'month' => null === $fact->notedAt ? null : Month::of($fact->notedAt)->value],
            $fact instanceof OpportunityFact => [
                'outcome' => $fact->outcome,
                'lossReason' => $fact->lossReason,
                'passages' => array_map(static fn (StagePassage $passage): array => ['stage' => $passage->stage, 'seconds' => $passage->seconds], $fact->passages),
            ],
            default => [],
        };
    }

    /**
     * An exchange is kept with its month only, the only part of its moment Reporting counts. An exchange kept without
     * `held` dates from before Reporting told held exchanges apart: it was held.
     *
     * @param array<string, mixed> $item
     */
    private static function factOf(Fact $about, array $item): Fact
    {
        $revision = Typed::int($item['revision']);
        $present = Typed::bool($item['present']);
        $month = Typed::stringOrNull($item['month'] ?? null);

        return match (true) {
            $about instanceof OrganizationFact => new OrganizationFact($about->accountId, new OrganizationId($about->id->value), $revision, $present, Typed::bool($item['located']), Typed::stringOrNull($item['region'] ?? null)),
            $about instanceof ExchangeFact => new ExchangeFact($about->accountId, new ExchangeId($about->id->value), $revision, $present, Typed::bool($item['held'] ?? true), null === $month ? null : new \DateTimeImmutable($month.'-01T00:00:00Z')),
            $about instanceof ContactFact => new ContactFact($about->accountId, new ContactId($about->id->value), $revision, $present),
            $about instanceof OpportunityFact => new OpportunityFact($about->accountId, new OpportunityId($about->id->value), $revision, $present, self::passagesOf($item), Typed::stringOrNull($item['outcome'] ?? null), Typed::stringOrNull($item['lossReason'] ?? null)),
            default => throw new \LogicException(sprintf('No item keeps a %s', $about::class)),
        };
    }

    /**
     * @param array<string, mixed> $item
     *
     * @return list<StagePassage>
     */
    private static function passagesOf(array $item): array
    {
        return array_map(static fn (array $passage): StagePassage => new StagePassage(Typed::string($passage['stage']), Typed::int($passage['seconds'])), Typed::documents($item['passages'] ?? []));
    }
}
