<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Calendar;

use Prospecter\Core\Connectors\Domain\Exception\CalendarRefusedThePush;
use Prospecter\Core\Connectors\Domain\Model\CalendarEntry;
use Prospecter\Core\Connectors\Domain\Model\ClientCredentials;
use Prospecter\Core\Connectors\Domain\Model\Connection;
use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\Connectors\Domain\Model\Guest;
use Prospecter\Core\Connectors\Domain\Model\HeldExchange;
use Prospecter\Core\Connectors\Domain\Model\Member;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\Connectors\Domain\Port\BookedLanguages;
use Prospecter\Core\Connectors\Domain\Port\ContactNames;
use Prospecter\Core\Connectors\Domain\Port\HeldExchanges;
use Prospecter\Core\Connectors\Domain\Port\ProviderCalendar;
use Prospecter\Core\Connectors\Domain\Repository\CalendarEntryRepository;
use Prospecter\Core\Connectors\Domain\Repository\ConnectionRepository;
use Prospecter\Core\Connectors\Domain\Repository\ProviderClientRepository;
use Prospecter\Core\Connectors\Domain\Service\Members;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class CalendarPusher
{
    use PublishesEvents;

    private const Provider PROVIDER = Provider::Google;
    private const string REFUSED = 'calendarRefusedThePush';

    public function __construct(
        private HeldExchanges $exchanges,
        private CalendarEntryRepository $entries,
        private ConnectionRepository $connections,
        private ProviderClientRepository $clients,
        private Members $members,
        private ContactNames $contactNames,
        private BookedLanguages $bookedLanguages,
        private ProviderCalendar $calendars,
        private Events $events,
    ) {
    }

    /**
     * The exchange is read again, so the latest state wins whatever the order its changes arrive in (ADR 0127).
     */
    public function follow(ExchangeId $id, AccountId $accountId, ?MemberId $by, \DateTimeImmutable $at): void
    {
        $exchange = $this->exchanges->find($accountId, $id);

        if (null !== $exchange && $exchange->belongsInTheCalendar()) {
            $this->push($exchange, $by, $at);
        } elseif (null === $exchange || $exchange->isCalledOff()) {
            $this->withdraw($id, $accountId, $exchange?->holder, $by, $at);
        }
    }

    public function push(HeldExchange $exchange, ?MemberId $by, \DateTimeImmutable $at): void
    {
        $connection = $this->connections->find($exchange->holder, self::PROVIDER);
        $client = $this->clients->find($exchange->accountId, self::PROVIDER);
        if (null === $connection || null === $client) {
            return;
        }

        $entry = $this->entries->find($exchange->id);
        try {
            $this->putInto($connection, $exchange, $entry, $client->credentials(), $at);
            $this->keepThePushOf($exchange, $entry, $connection, $by, $at);
        } catch (CalendarRefusedThePush) {
            $this->keepTheRefusal($entry ?? CalendarEntry::of($exchange, self::PROVIDER, $by, $at), $by, $at);
        }

        $this->connections->replace($connection);
        $this->publishWhatHappenedTo($connection);
    }

    private function putInto(Connection $connection, HeldExchange $exchange, ?CalendarEntry $entry, ClientCredentials $client, \DateTimeImmutable $at): void
    {
        $holder = $this->members->get($exchange->holder);
        $connection->push($exchange->asCalendarEvent($this->contactNameOf($exchange), $holder->reminderMinutesBefore, $holder->language, $this->guestOf($exchange, $holder, $entry)), $client, $this->calendars, $at);
    }

    private function guestOf(HeldExchange $exchange, Member $holder, ?CalendarEntry $entry): ?Guest
    {
        if (null === $exchange->contact || !$exchange->invitesItsContact()) {
            return null;
        }

        $details = $this->contactNames->contactDetailsOf($exchange->contact, $exchange->holder);
        if (null === $details?->email) {
            return null;
        }

        $isTold = $entry?->tellsItsGuestOfAPushOf($exchange) ?? true;
        $language = $this->bookedLanguages->languageOf($exchange->id) ?? $holder->language;

        return $exchange->isACall()
            ? new Guest($details->email, $language, $details->phoneNumber, $holder->firstName, $isTold)
            : new Guest($details->email, $language, isTold: $isTold);
    }

    private function contactNameOf(HeldExchange $exchange): ?string
    {
        return null === $exchange->contact ? null : $this->contactNames->nameOf($exchange->contact, $exchange->holder);
    }

    private function keepThePushOf(HeldExchange $exchange, ?CalendarEntry $entry, Connection $connection, ?MemberId $by, \DateTimeImmutable $at): void
    {
        if ($connection->isConnected()) {
            $entry ??= CalendarEntry::of($exchange, self::PROVIDER, $by, $at);
            $entry->pushed($exchange, $by, $at);
            $this->keep($entry);
        } elseif (null !== $entry) {
            $entry->awaits($by, $at);
            $this->keep($entry);
        }
    }

    private function keepTheRefusal(CalendarEntry $entry, ?MemberId $by, \DateTimeImmutable $at): void
    {
        $entry->refused(self::REFUSED, $by, $at);
        $this->keep($entry);
    }

    private function keep(CalendarEntry $entry): void
    {
        $this->entries->save($entry);
        $this->publishWhatHappenedTo($entry);
    }

    /**
     * Prospecting may no longer know an erased exchange's holder, so the entry names them.
     */
    private function withdraw(ExchangeId $id, AccountId $accountId, ?MemberId $holder, ?MemberId $by, \DateTimeImmutable $at): void
    {
        $entry = $this->entries->find($id);
        $member = $holder ?? $entry?->member();
        if (null === $member) {
            return;
        }

        $connection = $this->connections->find($member, self::PROVIDER);
        $client = $this->clients->find($accountId, self::PROVIDER);
        if (null === $connection || null === $client) {
            $this->forget($entry, $by, $at);

            return;
        }

        $this->withdrawFrom($connection, $id, $client->credentials(), $entry, $by, $at);
        $this->connections->replace($connection);
        $this->publishWhatHappenedTo($connection);
    }

    private function withdrawFrom(Connection $connection, ExchangeId $id, ClientCredentials $client, ?CalendarEntry $entry, ?MemberId $by, \DateTimeImmutable $at): void
    {
        try {
            $this->takeOut($connection, $id, $client, $entry, $at);
            $this->forget($entry, $by, $at);
        } catch (CalendarRefusedThePush $refusal) {
            if (null === $entry) {
                throw $refusal;
            }

            $this->keepTheRefusal($entry, $by, $at);
        }
    }

    private function takeOut(Connection $connection, ExchangeId $id, ClientCredentials $client, ?CalendarEntry $entry, \DateTimeImmutable $at): void
    {
        if (true === $entry?->invitesAGuestStillToComeAt($at)) {
            $connection->cancel($id, $client, $this->calendars, $at);
        } else {
            $connection->withdraw($id, $client, $this->calendars, $at);
        }
    }

    private function forget(?CalendarEntry $entry, ?MemberId $by, \DateTimeImmutable $at): void
    {
        if (null !== $entry) {
            $entry->forget($by, $at);
            $this->entries->remove($entry);
            $this->publishWhatHappenedTo($entry);
        }
    }
}
