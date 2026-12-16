<?php

declare(strict_types=1);

namespace Tests\App\Sales;

use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\Noting;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\Sales\Application\Port\ExchangeMomentsRetriever;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/** When the exchanges linked to opportunities are held, as Prospecting says. */
class ProspectingExchangeMomentsTest extends ApiTestCase
{
    private const string HELD_AT = '2026-10-10 09:00 UTC';

    private AccountId $account;
    private MemberId $holder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = new AccountId(self::newIdentity());
        $this->holder = new MemberId(self::newIdentity());
    }

    public function testAnExchangeGivesItsMoment(): void
    {
        $exchange = $this->noted();

        $this->assertEquals([$exchange->id()->value => new \DateTimeImmutable(self::HELD_AT)], self::service(ExchangeMomentsRetriever::class)->momentsOf($this->account, [$exchange->id()->value]));
    }

    public function testACancelledExchangeGivesNone(): void
    {
        $exchange = $this->planned();
        $exchange->cancel(null, $this->holder, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(ExchangeRepository::class)->save($exchange);

        $this->assertSame([], self::service(ExchangeMomentsRetriever::class)->momentsOf($this->account, [$exchange->id()->value]));
    }

    public function testAnotherAccountsExchangeGivesNone(): void
    {
        $exchange = $this->noted();

        $this->assertSame([], self::service(ExchangeMomentsRetriever::class)->momentsOf(new AccountId(self::newIdentity()), [$exchange->id()->value]));
    }

    private function noted(): Exchange
    {
        $exchange = Exchange::noted($this->gesture(), new ExchangeId(self::newIdentity()), $this->correspondent(), Noting::of(new ExchangeFacts(Channel::Call, Direction::Outbound, new \DateTimeImmutable(self::HELD_AT)), ExchangeStatus::Done));
        self::service(ExchangeRepository::class)->save($exchange);

        return $exchange;
    }

    private function planned(): Exchange
    {
        $exchange = Exchange::planned($this->gesture(), new ExchangeId(self::newIdentity()), $this->correspondent(), new ExchangeFacts(Channel::Call, Direction::Outbound, new \DateTimeImmutable('2027-01-10 09:00 UTC')));
        self::service(ExchangeRepository::class)->save($exchange);

        return $exchange;
    }

    private function correspondent(): ContactCorrespondent
    {
        $organization = Organization::prospectedBy($this->gesture(), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity('Safran SA'), new ContactDetails()));
        self::service(OrganizationRepository::class)->save($organization);

        return new ContactCorrespondent(new ContactId(self::newIdentity()), [$organization->id()]);
    }

    private function gesture(): Gesture
    {
        return new Gesture($this->account, $this->holder, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
    }
}
