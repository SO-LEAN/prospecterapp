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
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationOrder;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\Prospecting\Domain\Rule\FollowUpOrder;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final class FollowUpOrderTest extends TestCase
{
    private const string READING = '2026-11-20 10:00';
    private const string ACCOUNT = '0193a000-0000-7000-8000-00000000000a';
    private const string OLDEST = '0193a000-0000-7000-8000-000000000001';
    private const string OLDER = '0193a000-0000-7000-8000-000000000002';
    private const string NEWER = '0193a000-0000-7000-8000-000000000003';
    private const string NEWEST = '0193a000-0000-7000-8000-000000000004';

    /**
     * @param list<string> $expected
     */
    #[DataProvider('orders')]
    public function testTheFollowUpsComeInTheOrderAskedTheNewestOrganizationFirstOnATie(OrganizationOrder $order, array $expected): void
    {
        $followUps = [
            $this->followUp(self::OLDEST, '2026-11-17 09:00'),
            $this->followUp(self::OLDER, null),
            $this->followUp(self::NEWER, '2026-10-01 09:00'),
            $this->followUp(self::NEWEST, null),
        ];

        $this->assertSame($expected, $this->organizationsOf(FollowUpOrder::of($followUps, $order, false, new \DateTimeImmutable(self::READING))));
    }

    /**
     * @return iterable<string, array{OrganizationOrder, list<string>}>
     */
    public static function orders(): iterable
    {
        yield 'the newest organizations first' => [OrganizationOrder::Newest, [self::NEWEST, self::NEWER, self::OLDER, self::OLDEST]];
        yield 'the oldest last exchange first, none before' => [OrganizationOrder::LastExchangeAscending, [self::NEWEST, self::OLDER, self::NEWER, self::OLDEST]];
        yield 'the latest last exchange first, none after' => [OrganizationOrder::LastExchangeDescending, [self::OLDEST, self::NEWER, self::NEWEST, self::OLDER]];
        yield 'the warmest first' => [OrganizationOrder::Warmest, [self::OLDEST, self::NEWER, self::NEWEST, self::OLDER]];
        yield 'the coldest first, none before' => [OrganizationOrder::Coldest, [self::NEWEST, self::OLDER, self::NEWER, self::OLDEST]];
    }

    public function testWithoutNextStepKeepsOnlyTheFollowUpsWithNeitherAnExchangeToComeNorAnOpenToDo(): void
    {
        $followUps = [
            $this->followUp(self::OLDEST, '2026-11-17 09:00'),
            FollowUp::of(new AccountId(self::ACCOUNT), new OrganizationId(self::OLDER), [], [new Due('2026-11-21')]),
            FollowUp::of(new AccountId(self::ACCOUNT), new OrganizationId(self::NEWER), [new TrackedExchange(new ExchangeId(self::NEWER), ExchangeStatus::Planned, new \DateTimeImmutable('2026-11-25 09:00'), Channel::Call, Direction::Outbound)], []),
            $this->followUp(self::NEWEST, null),
        ];

        $this->assertSame([self::NEWEST, self::OLDEST], $this->organizationsOf(FollowUpOrder::of($followUps, OrganizationOrder::Newest, true, new \DateTimeImmutable(self::READING))));
    }

    private function followUp(string $organization, ?string $lastExchange): FollowUp
    {
        $exchanges = null === $lastExchange ? [] : [new TrackedExchange(new ExchangeId($organization), ExchangeStatus::Done, new \DateTimeImmutable($lastExchange), Channel::Call, Direction::Outbound)];

        return FollowUp::of(new AccountId(self::ACCOUNT), new OrganizationId($organization), $exchanges, []);
    }

    /**
     * @param list<FollowUp> $followUps
     *
     * @return list<string>
     */
    private function organizationsOf(array $followUps): array
    {
        return array_map(static fn (FollowUp $followUp): string => $followUp->organization()->value, $followUps);
    }
}
