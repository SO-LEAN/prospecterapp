<?php

declare(strict_types=1);

namespace App\Booking\Persistence;

use App\Shared\Persistence\Table;
use Prospecter\Core\Booking\Application\Port\AppointmentRetriever;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\AppointmentResponse;
use Prospecter\Core\Booking\Domain\Model\AppointmentId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the appointments, in one batch, from the items that `DynamoAppointmentRepository` writes. It does not restore
 * them (ADR 0088).
 */
final readonly class DynamoAppointmentRetriever implements AppointmentRetriever
{
    public function __construct(#[Target] private Table $bookingTable)
    {
    }

    /**
     * @param list<AppointmentId> $ids
     */
    public function ofIds(array $ids): array
    {
        $items = $this->bookingTable->items(array_map(static fn (AppointmentId $id): array => [BookingKeys::appointment($id->value), BookingKeys::APPOINTMENT], $ids));

        return array_map(static fn (array $item): AppointmentResponse => AppointmentDocument::response($item['appointment']), $items);
    }
}
