<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\FollowUpSheet;

/**
 * A follow-up's sheet reads its status and its temperature from its facts, at the moment of reading.
 */
final class FollowUpSheetTest extends TestCase
{
    private const string READING = '2026-11-27 10:00 UTC';

    public function testItsStatusIsTheOneItsExchangesGive(): void
    {
        $this->assertSame('inConversation', $this->sheet()->prospectingStatus());
    }

    public function testAnOpportunityWonMakesItAClient(): void
    {
        $this->assertSame('client', $this->sheet(won: true)->prospectingStatus());
    }

    public function testItsTemperatureFollowsItsLastConversationAtTheMomentOfReading(): void
    {
        $this->assertSame(['warm', 'cool'], [
            $this->sheet()->temperatureAt(new \DateTimeImmutable(self::READING)),
            $this->sheet()->temperatureAt(new \DateTimeImmutable('2027-01-20 10:00 UTC')),
        ]);
    }

    public function testAnOpenOpportunityMakesItHot(): void
    {
        $this->assertSame('hot', $this->sheet(opportunityOpen: true)->temperatureAt(new \DateTimeImmutable(self::READING)));
    }

    public function testItIsQuietForTheDaysSinceItsLastExchangeHeld(): void
    {
        $this->assertSame(7, $this->sheet()->quietDaysAsOf(new \DateTimeImmutable(self::READING)));
    }

    public function testAnExchangePlannedAfterTheMomentIsANextStep(): void
    {
        $this->assertSame([true, false], [
            $this->sheet(plannedAt: [new \DateTimeImmutable('2026-11-30 09:00 UTC')])->hasNextStepAsOf(new \DateTimeImmutable(self::READING)),
            $this->sheet(plannedAt: [new \DateTimeImmutable('2026-11-26 09:00 UTC')])->hasNextStepAsOf(new \DateTimeImmutable(self::READING)),
        ]);
    }

    public function testAnOpenToDoIsANextStep(): void
    {
        $this->assertTrue($this->sheet(openToDos: 1)->hasNextStepAsOf(new \DateTimeImmutable(self::READING)));
    }

    public function testItNamesItsOrganizationAndItsMissedCall(): void
    {
        $sheet = $this->sheet(missedCallAt: new \DateTimeImmutable('2026-11-26 14:00 UTC'));

        $this->assertEquals(['0193a000-0000-7000-8000-00000000000b', new \DateTimeImmutable('2026-11-26 14:00 UTC')], [$sheet->organization()->value, $sheet->missedCallAt()]);
    }

    /**
     * @param list<\DateTimeImmutable> $plannedAt
     */
    private function sheet(bool $won = false, bool $opportunityOpen = false, array $plannedAt = [], int $openToDos = 0, ?\DateTimeImmutable $missedCallAt = null): FollowUpSheet
    {
        return new FollowUpSheet(
            organizationId: '0193a000-0000-7000-8000-00000000000b',
            lastExchangeAt: new \DateTimeImmutable('2026-11-20 09:00 UTC'),
            lastExchangeChannel: 'call',
            plannedAt: $plannedAt,
            openToDos: $openToDos,
            statusByExchanges: 'inConversation',
            won: $won,
            lastConversationAt: new \DateTimeImmutable('2026-11-20 09:00 UTC'),
            opportunityOpen: $opportunityOpen,
            missedCallAt: $missedCallAt,
        );
    }
}
