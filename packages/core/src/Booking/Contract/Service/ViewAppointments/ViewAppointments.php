<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Contract\Service\ViewAppointments;

final readonly class ViewAppointments
{
    /**
     * @param list<string> $appointmentIds
     */
    public function __construct(public array $appointmentIds)
    {
    }
}
