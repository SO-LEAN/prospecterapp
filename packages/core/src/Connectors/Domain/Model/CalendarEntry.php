<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

use Prospecter\Core\Connectors\Domain\Event\CalendarEntryCreated;
use Prospecter\Core\Connectors\Domain\Event\CalendarEntryForgotten;
use Prospecter\Core\Connectors\Domain\Event\ExchangePushed;
use Prospecter\Core\Connectors\Domain\Event\PushPostponed;
use Prospecter\Core\Connectors\Domain\Event\PushRefused;
use Prospecter\Core\SharedKernel\Domain\Event\RecordsEvents;
use Prospecter\Core\SharedKernel\Domain\Event\ReleasesEvents;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Connectors keeps the entry to withdraw the event once Prospecting erased the exchange and no longer knows whose it
 * was. It also keeps it to put the event again without the contact's name once the contact is forgotten (ADR 0127).
 */
final class CalendarEntry implements ReleasesEvents
{
    use RecordsEvents;

    private SyncState $state = SyncState::Pending;
    private ?string $reason = null;
    private bool $invitesAGuest = false;

    private function __construct(
        private readonly ExchangeId $exchange,
        private readonly AccountId $accountId,
        private readonly MemberId $member,
        private readonly Provider $provider,
        private readonly ?ContactId $contact,
        private \DateTimeImmutable $startsAt,
        private \DateTimeImmutable $since,
    ) {
    }

    public static function of(HeldExchange $exchange, Provider $provider, ?MemberId $by, \DateTimeImmutable $at): self
    {
        $entry = new self($exchange->id, $exchange->accountId, $exchange->holder, $provider, $exchange->contact, $exchange->startsAt, $at);
        $entry->recordThat(new CalendarEntryCreated($exchange->accountId, $by, $exchange->id, $at));

        return $entry;
    }

    public function pushed(HeldExchange $exchange, ?MemberId $by, \DateTimeImmutable $at): void
    {
        $this->startsAt = $exchange->startsAt;
        $this->invitesAGuest = $exchange->invitesItsContact();
        $this->becomes(SyncState::Synced, null, $at);
        $this->recordThat(new ExchangePushed($this->accountId, $by, $this->exchange, $at));
    }

    public function refused(string $reason, ?MemberId $by, \DateTimeImmutable $at): void
    {
        $this->becomes(SyncState::Failed, $reason, $at);
        $this->recordThat(new PushRefused($this->accountId, $by, $this->exchange, $reason, $at));
    }

    public function awaits(?MemberId $by, \DateTimeImmutable $at): void
    {
        $this->becomes(SyncState::Pending, null, $at);
        $this->recordThat(new PushPostponed($this->accountId, $by, $this->exchange, $at));
    }

    public function forget(?MemberId $by, \DateTimeImmutable $at): void
    {
        $this->recordThat(new CalendarEntryForgotten($this->accountId, $by, $this->exchange, $at));
    }

    private function becomes(SyncState $state, ?string $reason, \DateTimeImmutable $at): void
    {
        $this->state = $state;
        $this->reason = $reason;
        $this->since = $at;
    }

    public function tellsItsGuestOfAPushOf(HeldExchange $exchange): bool
    {
        return !$this->invitesAGuest || $this->startsAt != $exchange->startsAt;
    }

    /**
     * Withdrawing such an event makes the provider tell the guest that it is cancelled.
     */
    public function invitesAGuestStillToComeAt(\DateTimeImmutable $at): bool
    {
        return $this->invitesAGuest && $this->startsAt >= $at;
    }

    public function hasFailed(): bool
    {
        return SyncState::Failed === $this->state;
    }

    public function exchange(): ExchangeId
    {
        return $this->exchange;
    }

    public function member(): MemberId
    {
        return $this->member;
    }

    public function contact(): ?ContactId
    {
        return $this->contact;
    }

    public function provider(): Provider
    {
        return $this->provider;
    }
}
