<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Organization\TrackFollowUp\TrackFollowUp;
use Prospecter\Core\Prospecting\Application\Policy\TrackFollowUpPolicy;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeErased;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeMarkedDone;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeNoLongerKeptFor;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStarted;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStopped;
use Prospecter\Core\Prospecting\Domain\Event\ToDoErased;
use Prospecter\Core\Prospecting\Domain\Event\ToDoNoLongerKeptFor;
use Prospecter\Core\Prospecting\Domain\Event\ToDoTickedOff;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\ToDoId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryExchangeRepository;
use Tests\Core\Double\InMemoryHeldExchangeRetriever;
use Tests\Core\Double\InMemoryToDoListRetriever;
use Tests\Core\Double\InMemoryToDoRepository;

final class TrackFollowUpPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string ACME = '01960000-0000-7000-8000-000000000003';
    private const string GLOBEX = '01960000-0000-7000-8000-000000000004';
    private const string CONTACT = '01960000-0000-7000-8000-000000000005';
    private const string EXCHANGE = '01960000-0000-7000-8000-000000000006';
    private const string TO_DO = '01960000-0000-7000-8000-000000000007';
    private const string AT = '2026-11-25 09:00 UTC';

    private InMemoryDatabase $database;

    protected function setUp(): void
    {
        $this->database = new InMemoryDatabase();
    }

    public function testAnOrganizationJustProspectedGetsItsFollowUp(): void
    {
        $started = new ProspectingStarted(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new OrganizationId(self::ACME), null, new \DateTimeImmutable(self::AT));

        $this->assertEquals([self::ACME => $this->tracking(self::ACME)], $this->policy()($started));
    }

    public function testAnOrganizationNoLongerProspectedLosesItsFollowUp(): void
    {
        $stopped = new ProspectingStopped(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new OrganizationId(self::ACME), new \DateTimeImmutable(self::AT));

        $this->assertEquals([self::ACME => $this->tracking(self::ACME)], $this->policy()($stopped));
    }

    public function testAnExchangeThatChangesTracksEachOrganizationKeepingItFromTheExchange(): void
    {
        new InMemoryExchangeRepository($this->database)->save(NotedExchange::with(self::EXCHANGE, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER, [self::ACME, self::GLOBEX]));

        $this->assertEquals([
            self::ACME => $this->tracking(self::ACME, self::EXCHANGE),
            self::GLOBEX => $this->tracking(self::GLOBEX, self::EXCHANGE),
        ], $this->policy()(new ExchangeMarkedDone(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ExchangeId(self::EXCHANGE), new \DateTimeImmutable(self::AT))));
    }

    public function testAnExchangeErasedSinceTracksNothing(): void
    {
        $this->assertSame([], $this->policy()(new ExchangeMarkedDone(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ExchangeId(self::EXCHANGE), new \DateTimeImmutable(self::AT))));
    }

    public function testAnExchangeErasedTracksTheOrganizationsThatKeptIt(): void
    {
        $erased = new ExchangeErased(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ExchangeId(self::EXCHANGE), [], new \DateTimeImmutable(self::AT), keptFor: [new OrganizationId(self::ACME)]);

        $this->assertEquals([self::ACME => $this->tracking(self::ACME, self::EXCHANGE)], $this->policy()($erased));
    }

    public function testAnExchangeNoLongerKeptForAnOrganizationTracksThatOrganizationToo(): void
    {
        new InMemoryExchangeRepository($this->database)->save(NotedExchange::with(self::EXCHANGE, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER, [self::GLOBEX]));
        $noLongerKept = new ExchangeNoLongerKeptFor(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ExchangeId(self::EXCHANGE), new OrganizationId(self::ACME), new \DateTimeImmutable(self::AT));

        $this->assertEquals([
            self::ACME => $this->tracking(self::ACME, self::EXCHANGE),
            self::GLOBEX => $this->tracking(self::GLOBEX, self::EXCHANGE),
        ], $this->policy()($noLongerKept));
    }

    public function testAToDoThatChangesTracksEachOrganizationKeepingIt(): void
    {
        new InMemoryToDoRepository($this->database)->save(NotedToDo::with(self::TO_DO, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER, [self::ACME, self::GLOBEX]));

        $this->assertEquals([
            self::ACME => $this->tracking(self::ACME),
            self::GLOBEX => $this->tracking(self::GLOBEX),
        ], $this->policy()(new ToDoTickedOff(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ToDoId(self::TO_DO), new \DateTimeImmutable(self::AT))));
    }

    public function testAToDoErasedSinceTracksNothing(): void
    {
        $this->assertSame([], $this->policy()(new ToDoTickedOff(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ToDoId(self::TO_DO), new \DateTimeImmutable(self::AT))));
    }

    public function testAToDoErasedTracksTheOrganizationsThatKeptIt(): void
    {
        $erased = new ToDoErased(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ToDoId(self::TO_DO), new \DateTimeImmutable(self::AT), [new OrganizationId(self::GLOBEX)]);

        $this->assertEquals([self::GLOBEX => $this->tracking(self::GLOBEX)], $this->policy()($erased));
    }

    public function testAToDoNoLongerKeptForAnOrganizationTracksThatOrganization(): void
    {
        $noLongerKept = new ToDoNoLongerKeptFor(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new ToDoId(self::TO_DO), new OrganizationId(self::ACME), new \DateTimeImmutable(self::AT));

        $this->assertEquals([self::ACME => $this->tracking(self::ACME)], $this->policy()($noLongerKept));
    }

    private function policy(): TrackFollowUpPolicy
    {
        return new TrackFollowUpPolicy(new InMemoryHeldExchangeRetriever($this->database), new InMemoryToDoListRetriever($this->database));
    }

    private function tracking(string $organization, ?string $exchange = null): TrackFollowUp
    {
        return new TrackFollowUp(
            accountId: self::ACCOUNT,
            organizationId: $organization,
            executedAt: new \DateTimeImmutable(self::AT),
            exchangeId: $exchange,
        );
    }
}
