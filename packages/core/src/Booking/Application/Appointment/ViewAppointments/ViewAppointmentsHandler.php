<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\Appointment\ViewAppointments;

use Prospecter\Core\Booking\Contract\Service\ViewAppointments\AppointmentResponse;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\ViewAppointments;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\ViewAppointmentsOutput;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\ViewAppointmentsService;
use Prospecter\Core\Booking\Domain\Model\Appointment;
use Prospecter\Core\Booking\Domain\Model\AppointmentId;
use Prospecter\Core\Booking\Domain\Repository\AppointmentRepository;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

final readonly class ViewAppointmentsHandler implements QueryHandler, ViewAppointmentsService
{
    public function __construct(private AppointmentRepository $appointments)
    {
    }

    public function __invoke(ViewAppointments $query, ViewAppointmentsOutput $output): void
    {
        $found = array_filter(array_map(fn (string $id): ?Appointment => $this->appointments->find(new AppointmentId($id)), $query->appointmentIds));

        $output->present(array_values(array_map(self::responseOf(...), $found)));
    }

    private static function responseOf(Appointment $appointment): AppointmentResponse
    {
        $booker = $appointment->booker();

        return new AppointmentResponse(
            $appointment->id()->value,
            $appointment->host()->value,
            $appointment->slot(),
            $appointment->minutes(),
            $appointment->channel()->value,
            $booker->firstName,
            $booker->lastName,
            $booker->phone->value,
            $booker->email->value,
            $appointment->subject(),
        );
    }
}
