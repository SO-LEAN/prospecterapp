<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

use Prospecter\Core\Booking\Domain\Event\AppointmentForgotten;
use Prospecter\Core\Booking\Domain\Event\SlotBooked;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Event\RecordsEvents;
use Prospecter\Core\SharedKernel\Domain\Event\ReleasesEvents;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

final class Appointment implements ReleasesEvents
{
    use RecordsEvents;

    private function __construct(
        private readonly AppointmentId $id,
        private readonly AccountId $accountId,
        private readonly MemberId $host,
        private readonly BookerId $bookerId,
        private readonly \DateTimeImmutable $slot,
        private readonly SlotDuration $duration,
        private readonly Channel $channel,
        private readonly Booker $booker,
        private readonly ?string $subject,
        private readonly \DateTimeImmutable $createdAt,
        private readonly ?Language $language,
    ) {
    }

    public static function booked(AccountId $accountId, MemberId $host, AppointmentRequest $request, \DateTimeImmutable $at): self
    {
        $appointment = new self($request->id, $accountId, $host, $request->bookerId, $request->slot, $request->duration, $request->channel, $request->booker, $request->subject, $at, $request->language);
        $appointment->recordThat(new SlotBooked($accountId, $host, $request->id, $request->bookerId, $at));

        return $appointment;
    }

    public function forget(\DateTimeImmutable $at): void
    {
        $this->recordThat(new AppointmentForgotten($this->accountId, $this->id, $at));
    }

    public function id(): AppointmentId
    {
        return $this->id;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function host(): MemberId
    {
        return $this->host;
    }

    public function bookerId(): BookerId
    {
        return $this->bookerId;
    }

    public function slot(): \DateTimeImmutable
    {
        return $this->slot;
    }

    public function end(): \DateTimeImmutable
    {
        return $this->slot->modify(sprintf('+%d minutes', $this->duration->value));
    }

    public function minutes(): int
    {
        return $this->duration->value;
    }

    public function channel(): Channel
    {
        return $this->channel;
    }

    public function booker(): Booker
    {
        return $this->booker;
    }

    public function subject(): ?string
    {
        return $this->subject;
    }

    public function isBookedBy(Email $email): bool
    {
        return $this->booker->hasEmail($email);
    }

    public function busyPeriod(): BusyPeriod
    {
        return new BusyPeriod($this->slot, $this->duration->value);
    }
}
