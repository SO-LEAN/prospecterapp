<?php

declare(strict_types=1);

namespace Tests\Core\Application\Booking;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Contract\Event\MemberRemoved;
use Prospecter\Core\Booking\Application\BookingPage\CloseTheRemovedHostsBooking\CloseTheRemovedHostsBooking;
use Prospecter\Core\Booking\Application\Policy\CloseTheRemovedHostsBookingPolicy;

class CloseTheRemovedHostsBookingPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string ADMINISTRATOR = '01960000-0000-7000-8000-000000000002';
    private const string REMOVED = '01960000-0000-7000-8000-000000000003';
    private const string AT = '2026-11-25 09:00 UTC';

    public function testTheRemovedMembersBookingIsClosedWhenTheyWereRemoved(): void
    {
        $this->assertEquals(
            new CloseTheRemovedHostsBooking(self::REMOVED, new \DateTimeImmutable(self::AT)),
            new CloseTheRemovedHostsBookingPolicy()(new MemberRemoved(self::ACCOUNT, self::ADMINISTRATOR, self::REMOVED, new \DateTimeImmutable(self::AT))),
        );
    }
}
