<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\FollowUpSheet;
use Prospecter\Core\Prospecting\Application\Organization\AccountFollowUps;

/**
 * An account's follow-ups keep, at the moment of reading, the organizations it still prospects that are to follow up.
 */
final class AccountFollowUpsTest extends TestCase
{
    private const string READING = '2026-11-27 10:00 UTC';
    private const string QUIET = '0193a000-0000-7000-8000-000000000001';
    private const string MISSED = '0193a000-0000-7000-8000-000000000002';
    private const string NO_LONGER_PROSPECTED = '0193a000-0000-7000-8000-000000000003';

    public function testItLeavesOutTheOrganizationsNoLongerProspected(): void
    {
        $this->assertNotContains(self::NO_LONGER_PROSPECTED, $this->organizationsToFollowUp());
    }

    public function testTheMissedCallsComeBeforeTheQuietOrganizations(): void
    {
        $this->assertSame([self::MISSED, self::QUIET], $this->organizationsToFollowUp());
    }

    public function testAMissedCallIsTheReasonToFollowUp(): void
    {
        $this->assertSame('missedCall', $this->reasonOf(self::MISSED));
    }

    public function testQuietIsTheReasonToFollowUpWithoutAMissedCall(): void
    {
        $this->assertSame('quiet', $this->reasonOf(self::QUIET));
    }

    public function testItNamesEachOrganization(): void
    {
        $followUps = $this->followUps();

        $this->assertSame(['Kiabi', 'Safran'], array_map($followUps->nameOf(...), $followUps->toFollowUpAt(new \DateTimeImmutable(self::READING), 14)));
    }

    /**
     * @return list<string>
     */
    private function organizationsToFollowUp(): array
    {
        return array_map(static fn (FollowUpSheet $followUp): string => $followUp->organizationId, $this->followUps()->toFollowUpAt(new \DateTimeImmutable(self::READING), 14));
    }

    private function reasonOf(string $organizationId): string
    {
        $followUps = $this->followUps();
        $followUp = array_find($followUps->followUps, static fn (FollowUpSheet $followUp): bool => $organizationId === $followUp->organizationId);
        self::assertNotNull($followUp);

        return $followUps->reasonToFollowUp($followUp, new \DateTimeImmutable(self::READING), 14);
    }

    private function followUps(): AccountFollowUps
    {
        return new AccountFollowUps(
            [$this->followUp(self::QUIET), $this->followUp(self::MISSED, new \DateTimeImmutable('2026-11-26 14:00 UTC')), $this->followUp(self::NO_LONGER_PROSPECTED)],
            [self::QUIET => 'Safran', self::MISSED => 'Kiabi'],
        );
    }

    private function followUp(string $organizationId, ?\DateTimeImmutable $missedCallAt = null): FollowUpSheet
    {
        return new FollowUpSheet($organizationId, new \DateTimeImmutable('2026-11-01 09:00 UTC'), 'call', [], 0, 'contacted', false, null, false, $missedCallAt);
    }
}
