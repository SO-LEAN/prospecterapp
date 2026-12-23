<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Service;

use Prospecter\Core\Booking\Domain\Exception\UnknownMember;
use Prospecter\Core\Booking\Domain\Port\ConnectedCalendars;
use Prospecter\Core\Booking\Domain\Port\Hosts;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class LinkAvailability
{
    public function __construct(
        private ConnectedCalendars $calendars,
        private Hosts $hosts,
    ) {
    }

    public function offersSlots(bool $open, MemberId $host): bool
    {
        return $open && $this->calendars->isConnectedFor($host) && $this->mayHoldBookers($host);
    }

    private function mayHoldBookers(MemberId $host): bool
    {
        try {
            return $this->hosts->readsPersonalData($host);
        } catch (UnknownMember) {
            return false;
        }
    }
}
