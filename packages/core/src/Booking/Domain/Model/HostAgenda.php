<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Contact\Email;

final readonly class HostAgenda
{
    /**
     * @param list<BusyPeriod>  $busyPeriods
     * @param list<Appointment> $appointments
     * @param list<string>      $publicHolidays YYYY-MM-DD
     */
    public function __construct(
        public array $busyPeriods,
        public array $appointments,
        public array $publicHolidays,
    ) {
    }

    public function appointmentOf(Email $booker): ?Appointment
    {
        return array_find($this->appointments, static fn (Appointment $appointment): bool => $appointment->isBookedBy($booker));
    }
}
