<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Booking\Application\Port\AppointmentRetriever;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\AppointmentResponse;
use Prospecter\Core\Booking\Domain\Model\Appointment;
use Prospecter\Core\Booking\Domain\Model\AppointmentId;
use Prospecter\Core\Booking\Domain\Model\Booker;
use Prospecter\Core\Booking\Domain\Model\Channel;
use Prospecter\Core\Booking\Domain\Model\SlotDuration;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

/**
 * Reads the appointments that the in-memory repository saved, without their getters, as the adapter reads them from
 * their items.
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
        $state = StateOf::the($appointment);
        $booker = $state->object('booker', Booker::class);

        return new AppointmentResponse(
            $state->object('id', AppointmentId::class)->value,
            $state->object('host', MemberId::class)->value,
            $state->object('slot', \DateTimeImmutable::class),
            $state->object('duration', SlotDuration::class)->value,
            $state->object('channel', Channel::class)->value,
            $booker->firstName,
            $booker->lastName,
            $booker->phone->value,
            $booker->email->value,
            $state->stringOrNull('subject'),
            $state->objectOrNull('language', Language::class)?->code(),
        );
    }
}
