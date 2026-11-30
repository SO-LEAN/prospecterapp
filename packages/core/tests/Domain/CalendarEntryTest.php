<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Connectors\Domain\Event\CalendarEntryCreated;
use Prospecter\Core\Connectors\Domain\Event\CalendarEntryForgotten;
use Prospecter\Core\Connectors\Domain\Event\ExchangePushed;
use Prospecter\Core\Connectors\Domain\Event\PushPostponed;
use Prospecter\Core\Connectors\Domain\Event\PushRefused;
use Prospecter\Core\Connectors\Domain\Model\CalendarEntry;
use Prospecter\Core\Connectors\Domain\Model\Channel;
use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\Connectors\Domain\Model\ExchangeStatus;
use Prospecter\Core\Connectors\Domain\Model\HeldExchange;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/** A calendar entry records each step of its exchange's push, by the member who asked for it or by nobody. */
final class CalendarEntryTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string HOLDER = '0190a1c0-0000-7000-8000-000000000002';
    private const string EXCHANGE = '0190a1c0-0000-7000-8000-000000000003';
    private const string AT = '2026-11-17 10:00';
    private const string LATER = '2026-11-17 11:00';

    public function testCreatingAnEntryRecordsItWithoutAMemberWhenNoneAskedForThePush(): void
    {
        $entry = CalendarEntry::of($this->exchange(), Provider::Google, null, $this->at());

        $this->assertEquals([new CalendarEntryCreated(new AccountId(self::ACCOUNT), null, new ExchangeId(self::EXCHANGE), $this->at())], $entry->releaseEvents());
    }

    public function testAPushThatReachedTheCalendarRecordsItByTheMemberWhoAskedForIt(): void
    {
        $entry = $this->created();

        $entry->pushed($this->exchange(), new MemberId(self::HOLDER), $this->later());

        $this->assertEquals([new ExchangePushed(new AccountId(self::ACCOUNT), new MemberId(self::HOLDER), new ExchangeId(self::EXCHANGE), $this->later())], $entry->releaseEvents());
    }

    public function testAPushTheProviderRefusedRecordsItsReasonWithoutAMemberWhenNoneAskedForIt(): void
    {
        $entry = $this->created();

        $entry->refused('calendarRefusedThePush', null, $this->later());

        $this->assertEquals([new PushRefused(new AccountId(self::ACCOUNT), null, new ExchangeId(self::EXCHANGE), 'calendarRefusedThePush', $this->later())], $entry->releaseEvents());
    }

    public function testAPushThatReachedNothingRecordsItByTheMemberWhoAskedForIt(): void
    {
        $entry = $this->created();

        $entry->awaits(new MemberId(self::HOLDER), $this->later());

        $this->assertEquals([new PushPostponed(new AccountId(self::ACCOUNT), new MemberId(self::HOLDER), new ExchangeId(self::EXCHANGE), $this->later())], $entry->releaseEvents());
    }

    public function testForgettingAnEntryRecordsItWithoutAMemberWhenNoneAskedForIt(): void
    {
        $entry = $this->created();

        $entry->forget(null, $this->later());

        $this->assertEquals([new CalendarEntryForgotten(new AccountId(self::ACCOUNT), null, new ExchangeId(self::EXCHANGE), $this->later())], $entry->releaseEvents());
    }

    private function created(): CalendarEntry
    {
        $entry = CalendarEntry::of($this->exchange(), Provider::Google, null, $this->at());
        $entry->releaseEvents();

        return $entry;
    }

    private function later(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::LATER);
    }

    private function exchange(): HeldExchange
    {
        return new HeldExchange(new ExchangeId(self::EXCHANGE), new AccountId(self::ACCOUNT), new MemberId(self::HOLDER), ExchangeStatus::Planned, Channel::Call, new \DateTimeImmutable('2026-11-20 14:00'), 30, null, null, null, null);
    }

    private function at(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::AT);
    }
}
