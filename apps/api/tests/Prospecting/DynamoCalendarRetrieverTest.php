<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use App\Prospecting\Persistence\DynamoExchangeRepository;
use App\Prospecting\Persistence\ExchangeKeys;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\Port\CalendarRetriever;
use Prospecter\Core\Prospecting\Application\ToDoInList;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\Due;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\Noting;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\Task;
use Prospecter\Core\Prospecting\Domain\Model\ToDo;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\Prospecting\Domain\Repository\ToDoRepository;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The calendar of a member, read from the links `DynamoExchangeRepository` writes with every exchange
 * (`CALENDAR#<member>`): the exchanges of a period, whatever their status, at the moment they happen, with who they
 * are with, and the to-dos due in the period.
 */
class DynamoCalendarRetrieverTest extends ApiTestCase
{
    private const string NOW = '2026-11-16 12:00 UTC';

    private Prospector $prospector;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()), true);
    }

    public function testThePeriodHoldsTheExchangesHappeningInItWhateverTheirStatusByTheirMoment(): void
    {
        $noted = $this->noted('2026-11-16 08:00 UTC');
        $cancelled = $this->planned('2026-11-20 09:00 UTC');
        $cancelled->cancel(null, $this->prospector->id, new \DateTimeImmutable(self::NOW));
        $planned = $this->planned('2026-11-17 13:00 UTC');
        $atTheEnd = $this->planned('2026-11-23 00:00 UTC');
        array_map($this->exchanges()->save(...), [$noted, $cancelled, $planned, $atTheEnd]);

        $this->assertSame([[$noted->id()->value, 'done'], [$planned->id()->value, 'planned'], [$cancelled->id()->value, 'cancelled']], self::described($this->calendarOf($this->prospector, '2026-11-16 00:00 UTC', '2026-11-23 00:00 UTC')));
    }

    public function testAMovedExchangeMovesInTheCalendar(): void
    {
        $exchange = $this->planned('2026-11-17 13:00 UTC');
        $this->exchanges()->save($exchange);

        $exchange->moveTo(new \DateTimeImmutable('2026-11-24 08:00 UTC'), null, $this->prospector->id, new \DateTimeImmutable(self::NOW));
        $this->exchanges()->save($exchange);

        $this->assertSame([], $this->calendarOf($this->prospector, '2026-11-16 00:00 UTC', '2026-11-23 00:00 UTC'));
        $this->assertSame([[$exchange->id()->value, 'planned']], self::described($this->calendarOf($this->prospector, '2026-11-23 00:00 UTC', '2026-11-30 00:00 UTC')));
    }

    public function testARemovedExchangeLeavesTheCalendar(): void
    {
        $exchange = $this->noted('2026-11-10 08:00 UTC');
        $this->exchanges()->save($exchange);

        $this->exchanges()->remove($exchange);

        $this->assertSame([], $this->calendarOf($this->prospector, '2026-11-09 00:00 UTC', '2026-11-16 00:00 UTC'));
    }

    public function testTheCalendarOfAColleagueHoldsNoneOfMine(): void
    {
        $this->exchanges()->save($this->noted('2026-11-10 08:00 UTC'));

        $this->assertSame([], $this->calendarOf(new Prospector(new MemberId(self::newIdentity()), $this->prospector->accountId, true), '2026-11-09 00:00 UTC', '2026-11-16 00:00 UTC'));
    }

    public function testTheExchangesWrittenBeforeTheCalendarsAreInItOnceTheirKeysAreWrittenAgain(): void
    {
        $exchange = $this->noted('2026-11-10 08:00 UTC');
        $this->exchanges()->save($exchange);
        $table = self::tableOf('prospecting');
        $table->batch([], [[ExchangeKeys::calendar($this->prospector->id->value), ExchangeKeys::exchange($exchange->id()->value)]]);
        $this->assertSame([], $this->calendarOf($this->prospector, '2026-11-09 00:00 UTC', '2026-11-16 00:00 UTC'));

        self::service(DynamoExchangeRepository::class)->writeTheKeysAgain();

        $this->assertSame([[$exchange->id()->value, 'done']], self::described($this->calendarOf($this->prospector, '2026-11-09 00:00 UTC', '2026-11-16 00:00 UTC')));
    }

    public function testAnExchangeWithAnOrganizationNoLongerKnownLeavesTheCalendar(): void
    {
        $exchange = Exchange::planned(new Gesture($this->prospector->accountId, $this->prospector->id, new \DateTimeImmutable(self::NOW)), new ExchangeId(self::newIdentity()), new OrganizationCorrespondent(new OrganizationId(self::newIdentity())), ExchangeFacts::planned(Channel::Meeting, new \DateTimeImmutable('2026-11-17 13:00 UTC'), Duration::inMinutes(null), null));
        $this->exchanges()->save($exchange);

        $this->assertSame([], $this->calendarOf($this->prospector, '2026-11-16 00:00 UTC', '2026-11-23 00:00 UTC'));
    }

    public function testThePeriodHoldsTheToDosDueOnItsDays(): void
    {
        $toDo = ToDo::noted(new Gesture($this->prospector->accountId, $this->prospector->id, new \DateTimeImmutable(self::NOW)), new ToDoId(self::newIdentity()), new ContactCorrespondent(new ContactId(self::newIdentity()), [new OrganizationId(self::newIdentity())]), new Task('Rappeler', new Due('2026-11-18')));
        self::service(ToDoRepository::class)->save($toDo);

        $calendar = self::service(CalendarRetriever::class)->of($this->prospector, new CalendarPeriod(new \DateTimeImmutable('2026-11-16 00:00 UTC'), new \DateTimeImmutable('2026-11-23 00:00 UTC')));

        $this->assertSame([$toDo->id()->value], array_map(static fn (ToDoInList $toDo): string => $toDo->id, $calendar->toDos));
    }

    /**
     * @return list<ExchangeInTimeline>
     */
    private function calendarOf(Prospector $holder, string $from, string $until): array
    {
        return self::service(CalendarRetriever::class)->of($holder, new CalendarPeriod(new \DateTimeImmutable($from), new \DateTimeImmutable($until)))->exchanges;
    }

    /**
     * @param list<ExchangeInTimeline> $exchanges
     *
     * @return list<array{string, string}>
     */
    private static function described(array $exchanges): array
    {
        return array_map(static fn (ExchangeInTimeline $exchange): array => [$exchange->id, $exchange->status], $exchanges);
    }

    private function noted(string $occurredAt): Exchange
    {
        return Exchange::noted(new Gesture($this->prospector->accountId, $this->prospector->id, new \DateTimeImmutable(self::NOW)), new ExchangeId(self::newIdentity()), new ContactCorrespondent(new ContactId(self::newIdentity()), [new OrganizationId(self::newIdentity())]), Noting::of(new ExchangeFacts(Channel::Call, Direction::Outbound, new \DateTimeImmutable($occurredAt)), ExchangeStatus::Done));
    }

    private function planned(string $plannedAt): Exchange
    {
        return Exchange::planned(new Gesture($this->prospector->accountId, $this->prospector->id, new \DateTimeImmutable(self::NOW)), new ExchangeId(self::newIdentity()), new ContactCorrespondent(new ContactId(self::newIdentity()), [new OrganizationId(self::newIdentity())]), ExchangeFacts::planned(Channel::Meeting, new \DateTimeImmutable($plannedAt), Duration::inMinutes(null), null));
    }

    private function exchanges(): ExchangeRepository
    {
        return self::service(ExchangeRepository::class);
    }
}
