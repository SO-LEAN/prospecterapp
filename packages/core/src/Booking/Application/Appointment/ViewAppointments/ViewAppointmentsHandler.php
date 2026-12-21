<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\Appointment\ViewAppointments;

use Prospecter\Core\Booking\Application\Port\AppointmentRetriever;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\ViewAppointments;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\ViewAppointmentsOutput;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\ViewAppointmentsService;
use Prospecter\Core\Booking\Domain\Model\AppointmentId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

final readonly class ViewAppointmentsHandler implements QueryHandler, ViewAppointmentsService
{
    public function __construct(private AppointmentRetriever $appointments)
    {
    }

    public function __invoke(ViewAppointments $query, ViewAppointmentsOutput $output): void
    {
        $output->present($this->appointments->ofIds(array_map(static fn (string $id): AppointmentId => new AppointmentId($id), $query->appointmentIds)));
    }
}
