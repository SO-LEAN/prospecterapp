<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Port;

use Prospecter\Core\Prospecting\Domain\Model\BookedAppointment;

interface BookedAppointments
{
    public function bookedAppointment(string $appointmentId): ?BookedAppointment;
}
