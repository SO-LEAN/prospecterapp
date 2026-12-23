<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Port;

use Prospecter\Core\PersonalData\Domain\Model\Booker;

interface Bookers
{
    public function bookerOf(string $appointmentId): ?Booker;
}
