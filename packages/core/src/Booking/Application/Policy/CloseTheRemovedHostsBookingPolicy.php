<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\Policy;

use Prospecter\Core\Accounts\Contract\Event\MemberRemoved;
use Prospecter\Core\Booking\Application\BookingPage\CloseTheRemovedHostsBooking\CloseTheRemovedHostsBooking;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When an administrator removes a member, the member's public link no longer offers any slot (ADR 0075). The
 * appointments already booked stay: the administrator was warned of them.
 */
final readonly class CloseTheRemovedHostsBookingPolicy implements Policy
{
    public function __invoke(MemberRemoved $event): CloseTheRemovedHostsBooking
    {
        return new CloseTheRemovedHostsBooking($event->memberId, $event->occurredAt);
    }
}
