<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Timeline\Timeline;

/**
 * A timeline offers its reader to read it, to log and to plan an exchange in it. A contact who waits for another
 * member to attach them is only read (ADR 0146).
 */
final class TimelineTest extends TestCase
{
    private const string HOLDER = '01890000-0000-7000-8000-000000000001';
    private const string COLLEAGUE = '01890000-0000-7000-8000-000000000002';

    public function testAnAttachedContactsTimelineOffersEverything(): void
    {
        $this->assertSame(['ViewTimeline', 'LogExchange', 'PlanExchange'], self::timeline(contactToAttachHolderId: null)->possibleIntentsFor(self::COLLEAGUE));
    }

    public function testTheHolderOfAContactToAttachLogsAndPlansWithThem(): void
    {
        $this->assertSame(['ViewTimeline', 'LogExchange', 'PlanExchange'], self::timeline(contactToAttachHolderId: self::HOLDER)->possibleIntentsFor(self::HOLDER));
    }

    public function testAColleagueOnlyReadsTheTimelineOfAContactToAttach(): void
    {
        $this->assertSame(['ViewTimeline'], self::timeline(contactToAttachHolderId: self::HOLDER)->possibleIntentsFor(self::COLLEAGUE));
    }

    private static function timeline(?string $contactToAttachHolderId): Timeline
    {
        return new Timeline([], null, [], 0, $contactToAttachHolderId);
    }
}
