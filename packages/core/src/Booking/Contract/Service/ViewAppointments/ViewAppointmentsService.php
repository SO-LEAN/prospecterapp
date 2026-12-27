<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Contract\Service\ViewAppointments;

interface ViewAppointmentsService
{
    public function __invoke(ViewAppointments $query, ViewAppointmentsOutput $output): void;
}
