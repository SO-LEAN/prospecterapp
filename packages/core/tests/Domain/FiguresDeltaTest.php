<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Reporting\Domain\Model\ExchangeFact;
use Prospecter\Core\Reporting\Domain\Model\ExchangeId;
use Prospecter\Core\Reporting\Domain\Model\FiguresChange;
use Prospecter\Core\Reporting\Domain\Model\OrganizationFact;
use Prospecter\Core\Reporting\Domain\Model\OrganizationId;
use Prospecter\Core\Reporting\Domain\Rule\FactSuccession;
use Prospecter\Core\Reporting\Domain\Rule\FiguresDelta;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * What a received fact changes in its account's figures when it replaces the known fact.
 */
class FiguresDeltaTest extends TestCase
{
    private const string ACCOUNT = '0199a000-0000-7000-8000-000000000001';
    private const string ORGANIZATION = '0199a000-0000-7000-8000-000000000002';
    private const string EXCHANGE = '0199a000-0000-7000-8000-000000000003';
    private const string STRASBOURG = '67482';
    private const string LYON = '69382';
    private const string GRAND_EST = '44';
    private const string AUVERGNE_RHONE_ALPES = '84';

    /**
     * @param array{int, int} $expected the change in active organizations, then in located organizations
     */
    #[DataProvider('organizations')]
    public function testAnOrganizationFact(?OrganizationFact $known, OrganizationFact $received, bool $replaces, array $expected): void
    {
        $this->assertSame($replaces, FactSuccession::replaces($received, $known));
        $change = FiguresDelta::between($known, $received);
        $this->assertSame($expected, [$change->activeOrganizations, $change->locatedOrganizations]);
    }

    /**
     * @return iterable<string, array{?OrganizationFact, OrganizationFact, bool, array{int, int}}>
     */
    public static function organizations(): iterable
    {
        yield 'none known, present and located' => [null, self::organization(1, true, true), true, [1, 1]];
        yield 'present, then located' => [self::organization(1, true, false), self::organization(2, true, true), true, [0, 1]];
        yield 'located, then terminal' => [self::organization(5, true, true), self::organization(0, false, false), true, [-1, -1]];
        yield 'none known, terminal' => [null, self::organization(0, false, false), true, [0, 0]];
        yield 'terminal, then present' => [self::organization(0, false, false), self::organization(1, true, true), false, [1, 1]];
        yield 'terminal twice' => [self::organization(0, false, false), self::organization(0, false, false), false, [0, 0]];
        yield 'an older revision' => [self::organization(5, true, true), self::organization(4, true, false), false, [0, -1]];
        yield 'the same revision' => [self::organization(5, true, true), self::organization(5, true, false), false, [0, -1]];
    }

    public function testAnOrganizationMovedToAnotherRegionLeavesTheFormerOne(): void
    {
        $change = FiguresDelta::between(self::locatedIn(1, self::STRASBOURG, 'FR'), self::locatedIn(2, self::LYON, 'FR'));

        $this->assertEquals(new FiguresChange(locatedByRegion: [self::AUVERGNE_RHONE_ALPES => 1, self::GRAND_EST => -1]), $change);
    }

    public function testAnOrganizationThatLosesItsPointLeavesItsRegion(): void
    {
        $unlocated = OrganizationFact::locatedIn(new AccountId(self::ACCOUNT), new OrganizationId(self::ORGANIZATION), 2, true, false, self::STRASBOURG, 'FR');

        $this->assertEquals(new FiguresChange(locatedOrganizations: -1, locatedByRegion: [self::GRAND_EST => -1]), FiguresDelta::between(self::locatedIn(1, self::STRASBOURG, 'FR'), $unlocated));
    }

    public function testAnOrganizationLocatedAbroadCountsInNoRegion(): void
    {
        $this->assertEquals(new FiguresChange(activeOrganizations: 1, locatedOrganizations: 1), FiguresDelta::between(null, self::locatedIn(1, self::STRASBOURG, 'DE')));
    }

    public function testAnExchangeMovedToAnotherMonthLeavesTheFormerOne(): void
    {
        $change = FiguresDelta::between(self::exchange(1, '2026-10-15 14:30'), self::exchange(2, '2026-09-30 09:00'));

        $this->assertEquals(new FiguresChange(exchanges: 0, exchangesByMonth: ['2026-09' => 1, '2026-10' => -1]), $change);
    }

    public function testAnExchangeKeptInItsMonthChangesNoFigure(): void
    {
        $this->assertEquals(FiguresChange::none(), FiguresDelta::between(self::exchange(1, '2026-10-15 14:30'), self::exchange(2, '2026-10-16 09:00')));
    }

    public function testAnErasedExchangeLeavesItsMonth(): void
    {
        $erased = ExchangeFact::withStatus(new AccountId(self::ACCOUNT), new ExchangeId(self::EXCHANGE), 0, false, null, null);

        $this->assertEquals(new FiguresChange(exchanges: -1, exchangesByMonth: ['2026-10' => -1]), FiguresDelta::between(self::exchange(1, '2026-10-15 14:30'), $erased));
    }

    /**
     * @param array{int, array<string, int>} $expected the change in exchanges, then each month's change
     */
    #[DataProvider('statuses')]
    public function testAnExchangeCountsOnceHeld(?string $known, ?string $received, array $expected): void
    {
        $change = FiguresDelta::between(null === $known ? null : self::exchange(1, '2026-11-17 14:00', $known), self::exchange(2, '2026-11-17 14:00', $received));

        $this->assertEquals(new FiguresChange(exchanges: $expected[0], exchangesByMonth: $expected[1]), $change);
    }

    /**
     * @return iterable<string, array{?string, ?string, array{int, array<string, int>}}>
     */
    public static function statuses(): iterable
    {
        yield 'planned' => [null, 'planned', [0, []]];
        yield 'planned, then done' => ['planned', 'done', [1, ['2026-11' => 1]]];
        yield 'planned, then missed' => ['planned', 'missed', [1, ['2026-11' => 1]]];
        yield 'planned, then cancelled' => ['planned', 'cancelled', [0, []]];
        yield 'done, then planned again' => ['done', 'planned', [-1, ['2026-11' => -1]]];
        yield 'published before it had a status' => [null, null, [1, ['2026-11' => 1]]];
    }

    private static function organization(int $revision, bool $present, bool $located): OrganizationFact
    {
        return new OrganizationFact(new AccountId(self::ACCOUNT), new OrganizationId(self::ORGANIZATION), $revision, $present, $located);
    }

    private static function locatedIn(int $revision, ?string $municipalityCode, ?string $country): OrganizationFact
    {
        return OrganizationFact::locatedIn(new AccountId(self::ACCOUNT), new OrganizationId(self::ORGANIZATION), $revision, true, true, $municipalityCode, $country);
    }

    private static function exchange(int $revision, string $notedAt, ?string $status = 'done'): ExchangeFact
    {
        return ExchangeFact::withStatus(new AccountId(self::ACCOUNT), new ExchangeId(self::EXCHANGE), $revision, true, $status, new \DateTimeImmutable($notedAt, new \DateTimeZone('UTC')));
    }
}
