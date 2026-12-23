<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Port;

use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface ConnectedCalendars
{
    public function isConnectedFor(MemberId $host): bool;
}
