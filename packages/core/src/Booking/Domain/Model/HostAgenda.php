<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Contact\Email;

/**
 * When a host is already busy from a given moment, the upcoming appointments that bookers made through the host's
 * link, and the public holidays of the host's account.
 */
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
