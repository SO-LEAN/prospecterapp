<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\Port;

use Prospecter\Core\Booking\Contract\Service\ViewAppointments\AppointmentResponse;
use Prospecter\Core\Booking\Domain\Model\AppointmentId;

/** Reads without restoring (ADR 0088). */
interface AppointmentRetriever
{
    /**
     * The appointments come in no particular order.
     *
     * @param list<AppointmentId> $ids
     *
     * @return list<AppointmentResponse>
     */
    public function ofIds(array $ids): array;
}
