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
use Prospecter\Core\Prospecting\Domain\Model\FollowUpReason;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\Prospecting\Domain\Rule\ToFollowUp;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final class ToFollowUpTest extends TestCase
{
    private const string READING = '2026-11-27 10:00';
    private const string ACCOUNT = '0193a000-0000-7000-8000-00000000000a';
    private const string ORGANIZATION = '0193a000-0000-7000-8000-00000000000b';

    /**
     * @param list<array{ExchangeStatus, string, Channel}> $exchanges
     * @param list<Due>                                    $openToDos
     */
    #[DataProvider('reasons')]
    public function testAnOrganizationIsToFollowUpOnceQuietWithoutANextStepOrForAMissedCall(array $exchanges, array $openToDos, ?FollowUpReason $reason): void
    {
        $followUp = $this->followUpOf(self::ORGANIZATION, $exchanges, $openToDos);

        $this->assertSame($reason, ToFollowUp::reasonFor($followUp, new \DateTimeImmutable(self::READING), 14));
    }

    /**
     * @return iterable<string, array{list<array{ExchangeStatus, string, Channel}>, list<Due>, ?FollowUpReason}>
     */
    public static function reasons(): iterable
    {
        yield 'quiet for 14 days' => [[[ExchangeStatus::Done, '2026-11-13 09:00', Channel::Email]], [], FollowUpReason::Quiet];
        yield 'quiet for 13 days' => [[[ExchangeStatus::Done, '2026-11-14 09:00', Channel::Email]], [], null];
        yield 'quiet, with an exchange to come' => [[[ExchangeStatus::Done, '2026-11-10 09:00', Channel::Email], [ExchangeStatus::Planned, '2026-11-30 09:00', Channel::Meeting]], [], null];
        yield 'quiet, with an open to-do' => [[[ExchangeStatus::Done, '2026-11-10 09:00', Channel::Email]], [new Due('2026-11-30')], null];
        yield 'never met' => [[], [], null];
        yield 'a call marked missed' => [[[ExchangeStatus::Missed, '2026-11-26 09:00', Channel::Call]], [], FollowUpReason::MissedCall];
        yield 'a call marked missed, with a next step' => [[[ExchangeStatus::Missed, '2026-11-26 09:00', Channel::Call]], [new Due('2026-11-30')], FollowUpReason::MissedCall];
        yield 'a call marked missed, quiet too' => [[[ExchangeStatus::Done, '2026-11-01 09:00', Channel::Email], [ExchangeStatus::Missed, '2026-11-13 09:00', Channel::Call]], [], FollowUpReason::MissedCall];
        yield 'a call planned whose moment has passed, never marked' => [[[ExchangeStatus::Planned, '2026-11-26 09:00', Channel::Call]], [], null];
    }

    public function testTheMissedCallsComeFirstTheOldestFirstThenTheQuietestTheNewestOrganizationFirstOnATie(): void
    {
        $followUps = [
            $this->followUpOf('0193a000-0000-7000-8000-000000000001', [[ExchangeStatus::Done, '2026-11-10 09:00', Channel::Email]]),
            $this->followUpOf('0193a000-0000-7000-8000-000000000002', [[ExchangeStatus::Missed, '2026-11-26 09:00', Channel::Call]]),
            $this->followUpOf('0193a000-0000-7000-8000-000000000003', [[ExchangeStatus::Done, '2026-11-01 09:00', Channel::Email]]),
            $this->followUpOf('0193a000-0000-7000-8000-000000000004', [[ExchangeStatus::Done, '2026-11-20 09:00', Channel::Email]]),
            $this->followUpOf('0193a000-0000-7000-8000-000000000005', [[ExchangeStatus::Missed, '2026-11-25 09:00', Channel::Call]]),
            $this->followUpOf('0193a000-0000-7000-8000-000000000006', [[ExchangeStatus::Done, '2026-11-10 18:00', Channel::Call]]),
        ];

        $this->assertSame(
            ['0193a000-0000-7000-8000-000000000005', '0193a000-0000-7000-8000-000000000002', '0193a000-0000-7000-8000-000000000003', '0193a000-0000-7000-8000-000000000006', '0193a000-0000-7000-8000-000000000001'],
            array_map(static fn (FollowUp $followUp): string => $followUp->organization()->value, ToFollowUp::among($followUps, new \DateTimeImmutable(self::READING), 14)),
        );
    }

    /**
     * @param list<array{ExchangeStatus, string, Channel}> $exchanges
     * @param list<Due>                                    $openToDos
     */
    private function followUpOf(string $organization, array $exchanges, array $openToDos = []): FollowUp
    {
        return FollowUp::of(new AccountId(self::ACCOUNT), new OrganizationId($organization), array_map(static fn (array $exchange): TrackedExchange => new TrackedExchange(new ExchangeId('0193a000-0000-7000-8000-'.substr(md5($organization.$exchange[1]), 0, 12)), $exchange[0], new \DateTimeImmutable($exchange[1]), $exchange[2], Direction::Outbound), $exchanges), $openToDos);
    }
}
