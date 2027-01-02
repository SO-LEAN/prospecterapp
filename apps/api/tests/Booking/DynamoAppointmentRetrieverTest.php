<?php

declare(strict_types=1);

namespace Tests\App\Booking;

use App\Booking\Persistence\BookingKeys;
use App\Shared\Typed;
use Prospecter\Core\Booking\Application\Port\AppointmentRetriever;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\AppointmentResponse;
use Prospecter\Core\Booking\Domain\Model\Appointment;
use Prospecter\Core\Booking\Domain\Model\AppointmentId;
use Prospecter\Core\Booking\Domain\Model\AppointmentRequest;
use Prospecter\Core\Booking\Domain\Model\Booker;
use Prospecter\Core\Booking\Domain\Model\BookerId;
use Prospecter\Core\Booking\Domain\Model\Channel;
use Prospecter\Core\Booking\Domain\Model\SlotDuration;
use Prospecter\Core\Booking\Domain\Repository\AppointmentRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;
use Tests\App\Base\ApiTestCase;

/**
 * The retriever reads the appointments from the items that the repository writes, without restoring them (ADR 0088).
 */
class DynamoAppointmentRetrieverTest extends ApiTestCase
{
    private const string SLOT = '2026-10-16T09:00:00+02:00';

    public function testAnAppointmentIsReadAsItWasBooked(): void
    {
        $appointment = $this->anAppointment(SlotDuration::ThirtyMinutes, 'Mission data en mars');

        $read = self::service(AppointmentRetriever::class)->ofIds([$appointment->id()]);

        $this->assertSame(
            [[$appointment->id()->value, $appointment->host()->value, self::SLOT, 'Europe/Paris', 30, 'videoCall', 'Ada', 'Lovelace', '+33612345678', 'ada@acme.fr', 'Mission data en mars']],
            array_map(self::factsOf(...), $read),
        );
    }

    public function testAnAppointmentIsReadInTheLanguageItWasBookedIn(): void
    {
        $appointment = $this->anAppointment(SlotDuration::FifteenMinutes, language: Language::English);

        $this->assertSame(['en'], array_map(static fn (AppointmentResponse $read): ?string => $read->language, self::service(AppointmentRetriever::class)->ofIds([$appointment->id()])));
    }

    public function testAnAppointmentWrittenBeforeTheLanguagesIsReadWithoutOne(): void
    {
        $appointment = $this->anAppointment(SlotDuration::FifteenMinutes, language: Language::English);

        $this->writtenWithout('language', $appointment);

        $this->assertSame([null], array_map(static fn (AppointmentResponse $read): ?string => $read->language, self::service(AppointmentRetriever::class)->ofIds([$appointment->id()])));
    }

    public function testOnlyTheAppointmentsKeptAreRead(): void
    {
        $one = $this->anAppointment(SlotDuration::FifteenMinutes);
        $other = $this->anAppointment(SlotDuration::FifteenMinutes);

        $read = self::service(AppointmentRetriever::class)->ofIds([$one->id(), new AppointmentId(self::newIdentity()), $other->id()]);

        $this->assertEqualsCanonicalizing([$one->id()->value, $other->id()->value], array_map(static fn (AppointmentResponse $appointment): string => $appointment->appointmentId, $read));
    }

    public function testAnAppointmentWrittenBeforeTheDurationsLastsFifteenMinutes(): void
    {
        $appointment = $this->anAppointment(SlotDuration::OneHour);

        $this->writtenBeforeTheDurations($appointment);

        $this->assertSame([15], array_map(static fn (AppointmentResponse $read): int => $read->durationInMinutes, self::service(AppointmentRetriever::class)->ofIds([$appointment->id()])));
    }

    private function anAppointment(SlotDuration $duration, ?string $subject = null, ?Language $language = null): Appointment
    {
        $appointment = Appointment::booked(
            new AccountId(self::newIdentity()),
            new MemberId(self::newIdentity()),
            new AppointmentRequest(
                new AppointmentId(self::newIdentity()),
                new BookerId(self::newIdentity()),
                new \DateTimeImmutable(self::SLOT)->setTimezone(new \DateTimeZone('Europe/Paris')),
                Channel::VideoCall,
                Booker::named('Ada', 'Lovelace', '06 12 34 56 78', 'ada@acme.fr'),
                $subject,
                $language,
            )->lasting($duration),
            new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS),
        );
        self::service(AppointmentRepository::class)->save($appointment);

        return $appointment;
    }

    /**
     * Its item as written before the appointments kept their duration.
     */
    private function writtenBeforeTheDurations(Appointment $appointment): void
    {
        $item = self::storedItem(self::tableOf('booking'), BookingKeys::appointment($appointment->id()->value), BookingKeys::APPOINTMENT);
        $document = Typed::document($item['appointment']);
        unset($document['minutes']);
        self::tableOf('booking')->batch([['appointment' => $document] + $item]);
    }

    /**
     * Its item as written before the appointments kept this field.
     */
    private function writtenWithout(string $field, Appointment $appointment): void
    {
        $item = self::storedItem(self::tableOf('booking'), BookingKeys::appointment($appointment->id()->value), BookingKeys::APPOINTMENT);
        $document = Typed::document($item['appointment']);
        unset($document[$field]);
        self::tableOf('booking')->batch([['appointment' => $document] + $item]);
    }

    /**
     * @return list<int|string|null>
     */
    private static function factsOf(AppointmentResponse $appointment): array
    {
        return [$appointment->appointmentId, $appointment->hostId, $appointment->startsAt->format(\DATE_ATOM), $appointment->startsAt->getTimezone()->getName(), $appointment->durationInMinutes, $appointment->channel, $appointment->firstName, $appointment->lastName, $appointment->phone, $appointment->email, $appointment->subject];
    }
}
