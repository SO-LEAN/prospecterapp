<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Exchange\KeepExchangesOfAttachedContact\KeepExchangesOfAttachedContact;
use Prospecter\Core\Prospecting\Application\Policy\KeepExchangesOfAttachedContactPolicy;
use Prospecter\Core\Prospecting\Domain\Event\ContactAdded;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryExchangeIdsRetriever;
use Tests\Core\Double\InMemoryExchangeRepository;

class KeepExchangesOfAttachedContactPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string CONTACT = '01960000-0000-7000-8000-000000000003';
    private const string ORGANIZATION = '01960000-0000-7000-8000-000000000004';
    private const string MEETING = '01960000-0000-7000-8000-000000000005';
    private const string CALL = '01960000-0000-7000-8000-000000000006';
    private const string ANOTHER_CONTACT = '01960000-0000-7000-8000-000000000007';
    private const string AT = '2026-11-25 09:00 UTC';

    private InMemoryExchangeRepository $exchanges;

    protected function setUp(): void
    {
        $this->exchanges = new InMemoryExchangeRepository(new InMemoryDatabase());
    }

    public function testEachExchangeOfAnAttachedContactFollowsThemIntoTheOrganizationByItsOwnCommand(): void
    {
        $this->exchanges->save(NotedExchange::with(self::MEETING, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER));
        $this->exchanges->save(NotedExchange::with(self::CALL, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER));
        $this->exchanges->save(NotedExchange::with(self::ANOTHER_CONTACT, new ContactId(self::ANOTHER_CONTACT), self::ACCOUNT, self::MEMBER));

        $this->assertEquals([
            self::MEETING => $this->keeping(self::MEETING),
            self::CALL => $this->keeping(self::CALL),
        ], $this->policy()($this->contactAdded()));
    }

    public function testAContactWithoutExchangeSendsNothing(): void
    {
        $this->assertSame([], $this->policy()($this->contactAdded()));
    }

    private function policy(): KeepExchangesOfAttachedContactPolicy
    {
        return new KeepExchangesOfAttachedContactPolicy(new InMemoryExchangeIdsRetriever($this->exchanges));
    }

    private function contactAdded(): ContactAdded
    {
        return new ContactAdded(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new OrganizationId(self::ORGANIZATION), new ContactId(self::CONTACT), new \DateTimeImmutable(self::AT));
    }

    private function keeping(string $exchange): KeepExchangesOfAttachedContact
    {
        return new KeepExchangesOfAttachedContact(
            accountId: self::ACCOUNT,
            memberId: self::MEMBER,
            organizationId: self::ORGANIZATION,
            exchangeId: $exchange,
            executedAt: new \DateTimeImmutable(self::AT),
        );
    }
}
