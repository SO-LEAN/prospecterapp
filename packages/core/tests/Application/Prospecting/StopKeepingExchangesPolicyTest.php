<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Exchange\StopKeepingExchanges\StopKeepingExchanges;
use Prospecter\Core\Prospecting\Application\Policy\StopKeepingExchangesPolicy;
use Prospecter\Core\Prospecting\Domain\Event\ProspectingStopped;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryExchangeIdsRetriever;
use Tests\Core\Double\InMemoryExchangeRepository;

class StopKeepingExchangesPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string SUBJECT = '01960000-0000-7000-8000-000000000003';
    private const string CONTACT = '01960000-0000-7000-8000-000000000004';
    private const string CALL = '01960000-0000-7000-8000-000000000005';
    private const string MEETING = '01960000-0000-7000-8000-000000000006';
    private const string ELSEWHERE = '01960000-0000-7000-8000-000000000007';
    private const string ANOTHER_ORGANIZATION = '01960000-0000-7000-8000-000000000008';
    private const string AT = '2026-11-25 09:00 UTC';

    private InMemoryExchangeRepository $exchanges;

    protected function setUp(): void
    {
        $this->exchanges = new InMemoryExchangeRepository(new InMemoryDatabase());
    }

    public function testAnOrganizationNoLongerProspectedStopsKeepingEachOfItsExchangesByItsOwnCommand(): void
    {
        $this->exchanges->save(NotedExchange::with(self::CALL, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER, [self::SUBJECT]));
        $this->exchanges->save(NotedExchange::with(self::MEETING, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER, [self::SUBJECT, self::ANOTHER_ORGANIZATION]));
        $this->exchanges->save(NotedExchange::with(self::ELSEWHERE, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER, [self::ANOTHER_ORGANIZATION]));

        $this->assertEquals([
            self::CALL => $this->stoppingToKeep(self::CALL),
            self::MEETING => $this->stoppingToKeep(self::MEETING),
        ], $this->policy()($this->prospectingStopped()));
    }

    public function testAnOrganizationWithoutExchangeSendsNothing(): void
    {
        $this->assertSame([], $this->policy()($this->prospectingStopped()));
    }

    private function policy(): StopKeepingExchangesPolicy
    {
        return new StopKeepingExchangesPolicy(new InMemoryExchangeIdsRetriever($this->exchanges));
    }

    private function prospectingStopped(): ProspectingStopped
    {
        return new ProspectingStopped(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new OrganizationId(self::SUBJECT), new \DateTimeImmutable(self::AT));
    }

    private function stoppingToKeep(string $exchange): StopKeepingExchanges
    {
        return new StopKeepingExchanges(
            memberId: self::MEMBER,
            organizationId: self::SUBJECT,
            exchangeId: $exchange,
            executedAt: new \DateTimeImmutable(self::AT),
        );
    }
}
