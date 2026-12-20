<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Agenda\MyDay;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\Port\MyDayRetriever;
use Prospecter\Core\Prospecting\Domain\Model\CalendarPeriod;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * A member's day, read from their agenda with who the exchanges are with: an exchange with an organization no longer
 * known is left out.
 */
class DynamoMyDayRetrieverTest extends ApiTestCase
{
    private const string NOW = '2026-11-13 10:00 UTC';

    private Prospector $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()), managesPersonalData: true);
    }

    public function testTheDaysExchangesThenTheFirstOnesAfterItWithAKnownInterlocutor(): void
    {
        $this->planned('2026-11-16 23:59 UTC', self::withAContact());
        $atMidnight = $this->planned('2026-11-17 00:00 UTC', self::withAContact());
        $this->planned('2026-11-17 12:00 UTC', new OrganizationCorrespondent(new OrganizationId(self::newIdentity())));
        $next = array_map(fn (int $day): Exchange => $this->planned(sprintf('2026-11-%d 09:00 UTC', $day), self::withAContact()), range(18, 23));

        $myDay = $this->myDay('2026-11-17 09:00 UTC');

        $this->assertSame(
            [[self::idOf($atMidnight)], array_map(self::idOf(...), array_slice($next, 0, MyDay::NEXT_EXCHANGES)), 7],
            [self::idsOf($myDay->today), self::idsOf($myDay->next), $myDay->upcoming],
        );
    }

    private function myDay(string $at): MyDay
    {
        return self::service(MyDayRetriever::class)->of($this->me, new CalendarPeriod(new \DateTimeImmutable('2026-11-17 00:00 UTC'), new \DateTimeImmutable('2026-11-18 00:00 UTC')), new \DateTimeImmutable($at));
    }

    private static function withAContact(): ContactCorrespondent
    {
        return new ContactCorrespondent(new ContactId(self::newIdentity()), [new OrganizationId(self::newIdentity())]);
    }

    private function planned(string $at, ContactCorrespondent|OrganizationCorrespondent $correspondent): Exchange
    {
        $facts = ExchangeFacts::planned(Channel::Meeting, new \DateTimeImmutable($at), Duration::inMinutes(30), null);
        $exchange = Exchange::planned(new Gesture($this->me->accountId, $this->me->id, new \DateTimeImmutable(self::NOW)), new ExchangeId(self::newIdentity()), $correspondent, $facts);
        self::service(ExchangeRepository::class)->save($exchange);

        return $exchange;
    }

    /**
     * @param list<ExchangeInTimeline> $exchanges
     *
     * @return list<string>
     */
    private static function idsOf(array $exchanges): array
    {
        return array_map(static fn (ExchangeInTimeline $exchange): string => $exchange->id, $exchanges);
    }

    private static function idOf(Exchange $exchange): string
    {
        return $exchange->id()->value;
    }
}
