<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Booking\Domain\Event\AppointmentForgotten;
use Prospecter\Core\Booking\Domain\Model\Appointment;
use Prospecter\Core\Booking\Domain\Model\AppointmentId;
use Prospecter\Core\Booking\Domain\Model\AppointmentRequest;
use Prospecter\Core\Booking\Domain\Model\Booker;
use Prospecter\Core\Booking\Domain\Model\BookerId;
use Prospecter\Core\Booking\Domain\Model\BusyPeriod;
use Prospecter\Core\Booking\Domain\Model\Channel;
use Prospecter\Core\Booking\Domain\Model\SlotDuration;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/** An appointment lasts the duration of its slot, and records what happens to it. */
final class AppointmentTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string HOST = '0190a1c0-0000-7000-8000-000000000002';
    private const string APPOINTMENT = '0190a1c0-0000-7000-8000-000000000003';
    private const string BOOKER = '0190a1c0-0000-7000-8000-000000000004';
    private const string BOOKED_AT = '2026-11-18 10:00';
    private const string FORGOTTEN_AT = '2026-11-19 09:00';

    public function testForgettingAnAppointmentRecordsItWithoutAMember(): void
    {
        $appointment = $this->booked();
        $appointment->releaseEvents();

        $appointment->forget(new \DateTimeImmutable(self::FORGOTTEN_AT));

        $this->assertEquals([new AppointmentForgotten(new AccountId(self::ACCOUNT), new AppointmentId(self::APPOINTMENT), new \DateTimeImmutable(self::FORGOTTEN_AT))], $appointment->releaseEvents());
    }

    public function testAnAppointmentEndsOnceItsSlotsDurationIsOver(): void
    {
        $appointment = $this->booked(SlotDuration::ThirtyMinutes);

        $this->assertEquals(new \DateTimeImmutable('2026-11-25 14:30'), $appointment->end());
    }

    public function testAnAppointmentKeepsItsHostBusyForItsSlotsDuration(): void
    {
        $appointment = $this->booked(SlotDuration::OneHour);

        $this->assertEquals(new BusyPeriod(new \DateTimeImmutable('2026-11-25 14:00'), 60), $appointment->busyPeriod());
    }

    private function booked(SlotDuration $duration = SlotDuration::FifteenMinutes): Appointment
    {
        $request = new AppointmentRequest(new AppointmentId(self::APPOINTMENT), new BookerId(self::BOOKER), new \DateTimeImmutable('2026-11-25 14:00'), Channel::Call, Booker::named('Ada', 'Lovelace', '06 12 34 56 78', 'ada@acme.fr'), null);

        return Appointment::booked(new AccountId(self::ACCOUNT), new MemberId(self::HOST), $request->lasting($duration), new \DateTimeImmutable(self::BOOKED_AT));
    }
}
