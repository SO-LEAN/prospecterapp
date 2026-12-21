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

    public function testItKeepsTheOrganizationsStillProspectedToFollowUpInTheirOrder(): void
    {
        $this->assertSame([self::MISSED, self::QUIET], array_map(static fn (FollowUpSheet $followUp): string => $followUp->organizationId, $this->followUps()->toFollowUpAt(new \DateTimeImmutable(self::READING), 14)));
    }

    public function testItSaysWhyEachIsToFollowUp(): void
    {
        $followUps = $this->followUps();
        [$missed, $quiet] = $followUps->toFollowUpAt(new \DateTimeImmutable(self::READING), 14);

        $this->assertSame(['missedCall', 'quiet'], [
            $followUps->reasonToFollowUp($missed, new \DateTimeImmutable(self::READING), 14),
            $followUps->reasonToFollowUp($quiet, new \DateTimeImmutable(self::READING), 14),
        ]);
    }

    public function testItNamesEachOrganization(): void
    {
        $followUps = $this->followUps();

        $this->assertSame(['Kiabi', 'Safran'], array_map($followUps->nameOf(...), $followUps->toFollowUpAt(new \DateTimeImmutable(self::READING), 14)));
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
