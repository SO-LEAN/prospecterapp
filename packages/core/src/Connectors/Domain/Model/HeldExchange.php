<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

/**
 * An exchange logged after it happened has no channel.
 */
final readonly class HeldExchange
{
    public function __construct(
        public ExchangeId $id,
        public AccountId $accountId,
        public MemberId $holder,
        private ExchangeStatus $status,
        private ?Channel $channel,
        public \DateTimeImmutable $startsAt,
        private ?int $durationInMinutes,
        private ?string $venue,
        public ?ContactId $contact,
        private ?OrganizationId $organization,
        private ?string $organizationName,
        private bool $linkRequested = false,
        private bool $bookedByLink = false,
    ) {
    }

    public function belongsInTheCalendar(): bool
    {
        return ExchangeStatus::Planned === $this->status && null !== $this->channel;
    }

    public function awaitsItsPushAt(\DateTimeImmutable $at): bool
    {
        return $this->belongsInTheCalendar() && $this->startsAt >= $at;
    }

    public function isHeldBy(MemberId $member): bool
    {
        return $this->holder->equals($member);
    }

    public function isCalledOff(): bool
    {
        return ExchangeStatus::Cancelled === $this->status;
    }

    public function staysInTheCalendar(): bool
    {
        return in_array($this->status, [ExchangeStatus::Done, ExchangeStatus::Missed], true) && null !== $this->channel;
    }

    public function isACall(): bool
    {
        return Channel::Call === $this->channel;
    }

    public function invitesItsContact(): bool
    {
        return $this->bookedByLink && null !== $this->contact;
    }

    /**
     * A forgotten contact has no name, so the event leaves the contact out and leads to the organization.
     */
    public function asCalendarEvent(?string $contactName, ?int $reminderMinutesBefore, Language $language, ?Guest $guest = null): CalendarEvent
    {
        return new CalendarEvent(
            $this->id,
            $this->channel ?? throw new \LogicException(sprintf('The exchange %s is not planned', $this->id)),
            $this->startsAt,
            $this->startsAt->modify(sprintf('+%d minutes', $this->durationInMinutes ?? 0)),
            $this->venue,
            null === $contactName ? null : $this->contact,
            $contactName,
            $this->organization,
            $this->organizationName,
            $reminderMinutesBefore,
            $language,
            $this->asksForALink(),
            $guest,
        );
    }

    private function asksForALink(): bool
    {
        return $this->linkRequested && $this->belongsInTheCalendar() && Channel::VideoCall === $this->channel && null === $this->venue;
    }
}
