<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\Port;

use Prospecter\Core\Booking\Contract\Service\ViewAppointments\AppointmentResponse;
use Prospecter\Core\Booking\Domain\Model\AppointmentId;

/**
 * Reads appointments as the other contexts know them (ADR 0164), without restoring them (ADR 0088).
 */
interface AppointmentRetriever
{
    /**
     * Returns the appointments with these ids that Booking still keeps, in no particular order.
     *
     * @param list<AppointmentId> $ids
     *
     * @return list<AppointmentResponse>
     */
    public function ofIds(array $ids): array;
}
