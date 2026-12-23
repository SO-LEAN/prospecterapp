<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\PersonalData\Contract\Event\BookerIdentified;
use Prospecter\Core\Prospecting\Application\Exchange\PlanBookedAppointment\PlanBookedAppointment;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class PlanBookedAppointmentPolicy implements Policy
{
    public function __invoke(BookerIdentified $event): PlanBookedAppointment
    {
        return new PlanBookedAppointment(
            appointmentId: $event->appointmentId,
            hostId: $event->hostId,
            contactId: $event->personId,
            executedAt: $event->occurredAt,
        );
    }
}
