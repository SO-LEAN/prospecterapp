<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\Due;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\Milestone;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final class FollowUpTest extends TestCase
{
    private const string READING = '2026-11-20 10:00';

    public function testTheLastExchangeIsTheLatestDoneOrMissed(): void
    {
        $followUp = $this->followUpOf([
            $this->exchange(ExchangeStatus::Done, '2026-11-10 09:00', Channel::Call),
            $this->exchange(ExchangeStatus::Missed, '2026-11-17 14:00', Channel::VideoCall),
            $this->exchange(ExchangeStatus::Done, '2026-11-12 09:00', Channel::Email),
        ]);

        $this->assertEquals(new Milestone(new \DateTimeImmutable('2026-11-17 14:00'), Channel::VideoCall), $followUp->lastExchange());
    }

    public function testAnExchangeLeftPlannedOrCancelledIsNoLastExchange(): void
    {
        $followUp = $this->followUpOf([
            $this->exchange(ExchangeStatus::Planned, '2026-11-17 14:00', Channel::VideoCall),
            $this->exchange(ExchangeStatus::Cancelled, '2026-11-18 14:00', Channel::Meeting),
        ]);

        $this->assertNull($followUp->lastExchange());
    }

    public function testTheNextExchangeIsTheFirstPlannedOneStillToCome(): void
    {
        $followUp = $this->followUpOf([
            $this->exchange(ExchangeStatus::Planned, '2026-11-18 14:00', Channel::Meeting),
            $this->exchange(ExchangeStatus::Planned, '2026-11-29 18:45', Channel::VideoCall),
            $this->exchange(ExchangeStatus::Cancelled, '2026-11-21 09:00', Channel::Meeting),
            $this->exchange(ExchangeStatus::Planned, '2026-11-25 11:00', Channel::Call),
        ]);

        $this->assertEquals(new Milestone(new \DateTimeImmutable('2026-11-25 11:00'), Channel::Call), $followUp->nextExchangeAsOf(new \DateTimeImmutable(self::READING)));
    }

    public function testWithoutAPlannedExchangeToComeThereIsNoNextExchange(): void
    {
        $followUp = $this->followUpOf([$this->exchange(ExchangeStatus::Planned, '2026-11-20 10:00', Channel::Call)]);

        $this->assertNull($followUp->nextExchangeAsOf(new \DateTimeImmutable(self::READING)));
    }

    public function testItCountsTheOpenToDosAndTheNextIsTheEarliestDueOverdueIncluded(): void
    {
        $followUp = $this->followUpOf([], [new Due('2026-11-25'), new Due('2026-11-15', '09:00'), new Due('2026-11-15')]);

        $this->assertSame(3, $followUp->openToDos());
        $this->assertEquals(new Due('2026-11-15'), $followUp->nextDue());
    }

    /**
     * @param list<array{ExchangeStatus, string}> $exchanges
     * @param list<Due>                           $openToDos
     */
    #[DataProvider('nextSteps')]
    public function testANextStepIsAnExchangeToComeOrAnOpenToDo(array $exchanges, array $openToDos, bool $hasNextStep): void
    {
        $followUp = $this->followUpOf(array_map(fn (array $exchange): TrackedExchange => $this->exchange($exchange[0], $exchange[1], Channel::Call), $exchanges), $openToDos);

        $this->assertSame($hasNextStep, $followUp->hasNextStepAsOf(new \DateTimeImmutable(self::READING)));
    }

    /**
     * @return iterable<string, array{list<array{ExchangeStatus, string}>, list<Due>, bool}>
     */
    public static function nextSteps(): iterable
    {
        yield 'nothing' => [[], [], false];
        yield 'an exchange held' => [[[ExchangeStatus::Done, '2026-11-19 10:00']], [], false];
        yield 'an exchange planned and passed' => [[[ExchangeStatus::Planned, '2026-11-19 10:00']], [], false];
        yield 'an exchange cancelled' => [[[ExchangeStatus::Cancelled, '2026-11-21 10:00']], [], false];
        yield 'an exchange to come' => [[[ExchangeStatus::Planned, '2026-11-21 10:00']], [], true];
        yield 'an open to-do' => [[], [new Due('2026-11-12')], true];
    }

    public function testItIsQuietForTheDaysSinceItsLastExchangeOnTheReadersClock(): void
    {
        $followUp = $this->followUpOf([$this->exchange(ExchangeStatus::Done, '2026-11-10 23:30 UTC', Channel::Call)]);

        $this->assertSame(16, $followUp->quietDaysAsOf(new \DateTimeImmutable('2026-11-27 12:00', new \DateTimeZone('Europe/Paris'))));
    }

    public function testWithoutAnExchangeHeldItIsQuietForNoDays(): void
    {
        $followUp = $this->followUpOf([$this->exchange(ExchangeStatus::Planned, '2026-11-10 09:00', Channel::Call)]);

        $this->assertNull($followUp->quietDaysAsOf(new \DateTimeImmutable(self::READING)));
    }

    public function testAMissedCallIsTheOldestCallPlannedBeforeTheMomentAndNeverLogged(): void
    {
        $followUp = $this->followUpOf([
            $this->exchange(ExchangeStatus::Planned, '2026-11-19 09:00', Channel::Call),
            $this->exchange(ExchangeStatus::Planned, '2026-11-18 09:00', Channel::Call),
            $this->exchange(ExchangeStatus::Planned, '2026-11-21 09:00', Channel::Call),
        ]);

        $this->assertEquals(new Milestone(new \DateTimeImmutable('2026-11-18 09:00'), Channel::Call), $followUp->missedCallAsOf(new \DateTimeImmutable(self::READING)));
    }

    public function testACallPlannedBeforeTheLastExchangeHeldIsNoLongerMissed(): void
    {
        $followUp = $this->followUpOf([
            $this->exchange(ExchangeStatus::Planned, '2026-11-18 09:00', Channel::Call),
            $this->exchange(ExchangeStatus::Done, '2026-11-19 09:00', Channel::Email),
        ]);

        $this->assertNull($followUp->missedCallAsOf(new \DateTimeImmutable(self::READING)));
    }

    /**
     * @param array{ExchangeStatus, string, Channel} $exchange
     */
    #[DataProvider('noMissedCalls')]
    public function testOnlyACallPlannedThatHasPassedIsMissed(array $exchange): void
    {
        $followUp = $this->followUpOf([$this->exchange(...$exchange)]);

        $this->assertNull($followUp->missedCallAsOf(new \DateTimeImmutable(self::READING)));
    }

    /**
     * @return iterable<string, array{array{ExchangeStatus, string, Channel}}>
     */
    public static function noMissedCalls(): iterable
    {
        yield 'a call planned at the moment' => [[ExchangeStatus::Planned, '2026-11-20 10:00', Channel::Call]];
        yield 'a call logged missed' => [[ExchangeStatus::Missed, '2026-11-19 09:00', Channel::Call]];
        yield 'a video call planned that has passed' => [[ExchangeStatus::Planned, '2026-11-19 09:00', Channel::VideoCall]];
    }

    public function testItsTemperatureFollowsItsLastConversationNotAMessageSentSince(): void
    {
        $followUp = $this->followUpOf([
            $this->exchange(ExchangeStatus::Done, '2026-10-01 09:00', Channel::Call),
            $this->exchange(ExchangeStatus::Done, '2026-11-19 09:00', Channel::Email),
        ]);

        $this->assertSame(Temperature::Cool, $followUp->temperatureAsOf(new \DateTimeImmutable(self::READING)));
    }

    private function exchange(ExchangeStatus $status, string $at, Channel $channel): TrackedExchange
    {
        return new TrackedExchange(new ExchangeId('0193a000-0000-7000-8000-'.substr(md5($at.$status->value), 0, 12)), $status, new \DateTimeImmutable($at), $channel, Direction::Outbound);
    }

    /**
     * @param list<TrackedExchange> $exchanges
     * @param list<Due>             $openToDos
     */
    private function followUpOf(array $exchanges, array $openToDos = []): FollowUp
    {
        return FollowUp::of(new AccountId('0193a000-0000-7000-8000-00000000000a'), new OrganizationId('0193a000-0000-7000-8000-00000000000b'), $exchanges, $openToDos);
    }
}
