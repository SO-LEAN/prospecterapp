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
     * Returns those of the appointments that Booking still keeps among these ids, in no particular order.
     *
     * @param list<AppointmentId> $ids
     *
     * @return list<AppointmentResponse>
     */
    public function ofIds(array $ids): array;
}
