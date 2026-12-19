<?php

declare(strict_types=1);

namespace App\Prospecting\AntiCorruption;

use Prospecter\Core\Booking\Contract\Service\ViewAppointments\KeptAppointments;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\ViewAppointments;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\ViewAppointmentsService;
use Prospecter\Core\Prospecting\Domain\Model\BookedAppointment;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Port\BookedAppointments;

/**
 * Anticorruption layer (ADR 0045, 0089). Prospecting learns from Booking what a booker booked. It asks Booking about
 * a set of one appointment.
 */
final readonly class BookingBookedAppointments implements BookedAppointments
{
    public function __construct(private ViewAppointmentsService $viewAppointmentsService)
    {
    }

    public function bookedAppointment(string $appointmentId): ?BookedAppointment
    {
        $kept = new KeptAppointments();
        ($this->viewAppointmentsService)(new ViewAppointments([$appointmentId]), $kept);
        $appointment = $kept->appointments[0] ?? null;

        return null === $appointment ? null : new BookedAppointment($appointment->startsAt, Duration::inMinutes($appointment->durationInMinutes), Channel::from($appointment->channel), $appointment->subject);
    }
}
