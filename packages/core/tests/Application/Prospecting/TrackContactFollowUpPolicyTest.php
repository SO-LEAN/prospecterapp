<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Contact\TrackContactFollowUp\TrackContactFollowUp;
use Prospecter\Core\Prospecting\Application\Policy\TrackContactFollowUpPolicy;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachForgotten;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeErased;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeMarkedDone;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\Noting;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryExchangeRepository;
use Tests\Core\Double\InMemoryHeldExchangeRetriever;

final class TrackContactFollowUpPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string ACME = '01960000-0000-7000-8000-000000000003';
    private const string CONTACT = '01960000-0000-7000-8000-000000000005';
    private const string EXCHANGE = '01960000-0000-7000-8000-000000000006';
    private const string AT = '2026-11-25 09:00 UTC';

    private InMemoryDatabase $database;

    protected function setUp(): void
    {
        $this->database = new InMemoryDatabase();
    }

    public function testAnExchangeThatChangesTracksItsContactFromTheExchange(): void
    {
        new InMemoryExchangeRepository($this->database)->save(NotedExchange::with(self::EXCHANGE, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER, [self::ACME]));

        $this->assertEquals([self::CONTACT => $this->tracking(self::CONTACT, self::EXCHANGE)], $this->policy()(new ExchangeMarkedDone(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ExchangeId(self::EXCHANGE), new \DateTimeImmutable(self::AT))));
    }

    public function testAnExchangeWithTheOrganizationItselfTracksNoContact(): void
    {
        $gesture = new Gesture(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new \DateTimeImmutable(self::AT));
        new InMemoryExchangeRepository($this->database)->save(Exchange::noted($gesture, new ExchangeId(self::EXCHANGE), new OrganizationCorrespondent(new OrganizationId(self::ACME)), Noting::of(new ExchangeFacts(Channel::Call, Direction::Outbound, new \DateTimeImmutable(self::AT), 'Standard'), ExchangeStatus::Done)));

        $this->assertSame([], $this->policy()(new ExchangeMarkedDone(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ExchangeId(self::EXCHANGE), new \DateTimeImmutable(self::AT))));
    }

    public function testAnExchangeErasedSinceTracksNothing(): void
    {
        $this->assertSame([], $this->policy()(new ExchangeMarkedDone(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ExchangeId(self::EXCHANGE), new \DateTimeImmutable(self::AT))));
    }

    public function testAnExchangeErasedWithTheOrganizationItselfTracksNoContact(): void
    {
        $erased = new ExchangeErased(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ExchangeId(self::EXCHANGE), [], new \DateTimeImmutable(self::AT));

        $this->assertSame([], $this->policy()($erased));
    }

    public function testAnExchangeErasedTracksTheContactItNamed(): void
    {
        $erased = new ExchangeErased(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ExchangeId(self::EXCHANGE), [], new \DateTimeImmutable(self::AT), contact: new ContactId(self::CONTACT));

        $this->assertEquals([self::CONTACT => $this->tracking(self::CONTACT, self::EXCHANGE)], $this->policy()($erased));
    }

    public function testAContactToAttachForgottenTracksWhereTheyStand(): void
    {
        $forgotten = new ContactToAttachForgotten(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ContactId(self::CONTACT), new \DateTimeImmutable(self::AT));

        $this->assertEquals([self::CONTACT => new TrackContactFollowUp(
            accountId: self::ACCOUNT,
            contactId: self::CONTACT,
            exchangeId: null,
            executedAt: new \DateTimeImmutable(self::AT),
        )], $this->policy()($forgotten));
    }

    private function policy(): TrackContactFollowUpPolicy
    {
        return new TrackContactFollowUpPolicy(new InMemoryHeldExchangeRetriever($this->database));
    }

    private function tracking(string $contact, string $exchange): TrackContactFollowUp
    {
        return new TrackContactFollowUp(
            accountId: self::ACCOUNT,
            contactId: $contact,
            exchangeId: $exchange,
            executedAt: new \DateTimeImmutable(self::AT),
        );
    }
}
