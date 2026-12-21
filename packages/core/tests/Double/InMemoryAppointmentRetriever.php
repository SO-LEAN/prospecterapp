<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Booking\Application\Port\AppointmentRetriever;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\AppointmentResponse;
use Prospecter\Core\Booking\Domain\Model\Appointment;
use Prospecter\Core\Booking\Domain\Model\AppointmentId;

/**
 * Reads the appointments that the in-memory repository saved, as the adapter reads them from their items.
 */
final readonly class InMemoryAppointmentRetriever implements AppointmentRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    /**
     * @param list<AppointmentId> $ids
     */
    public function ofIds(array $ids): array
    {
        return array_values(array_map(self::responseOf(...), array_filter(array_map(fn (AppointmentId $id): ?Appointment => $this->database->appointment($id->value), $ids))));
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
