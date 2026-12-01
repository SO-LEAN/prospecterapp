<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\Prospecting\Application\Exchange\KeepExchangesOfForgottenContact\KeepExchangesOfForgottenContact;
use Prospecter\Core\Prospecting\Application\Policy\KeepExchangesOfForgottenContactPolicy;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryExchangeIdsRetriever;
use Tests\Core\Double\InMemoryExchangeRepository;

class KeepExchangesOfForgottenContactPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string CONTACT = '01960000-0000-7000-8000-000000000003';
    private const string CALL = '01960000-0000-7000-8000-000000000004';
    private const string EMAIL = '01960000-0000-7000-8000-000000000005';
    private const string ANOTHER_CONTACT = '01960000-0000-7000-8000-000000000006';
    private const string AT = '2026-11-25 09:00 UTC';

    private InMemoryExchangeRepository $exchanges;

    protected function setUp(): void
    {
        $this->exchanges = new InMemoryExchangeRepository(new InMemoryDatabase());
    }

    public function testEachExchangeOfAForgottenContactIsKeptToBeRedactedByItsOwnCommand(): void
    {
        $this->exchanges->save(NotedExchange::with(self::CALL, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER));
        $this->exchanges->save(NotedExchange::with(self::EMAIL, new ContactId(self::CONTACT), self::ACCOUNT, self::MEMBER));
        $this->exchanges->save(NotedExchange::with(self::ANOTHER_CONTACT, new ContactId(self::ANOTHER_CONTACT), self::ACCOUNT, self::MEMBER));

        $this->assertEquals([
            self::CALL => $this->keeping(self::CALL),
            self::EMAIL => $this->keeping(self::EMAIL),
        ], $this->policy()($this->contactForgotten()));
    }

    public function testAContactWithoutExchangeSendsNothing(): void
    {
        $this->assertSame([], $this->policy()($this->contactForgotten()));
    }

    private function policy(): KeepExchangesOfForgottenContactPolicy
    {
        return new KeepExchangesOfForgottenContactPolicy(new InMemoryExchangeIdsRetriever($this->exchanges));
    }

    private function contactForgotten(): ContactForgotten
    {
        return new ContactForgotten(self::ACCOUNT, self::MEMBER, self::CONTACT, new \DateTimeImmutable(self::AT));
    }

    private function keeping(string $exchange): KeepExchangesOfForgottenContact
    {
        return new KeepExchangesOfForgottenContact(
            accountId: self::ACCOUNT,
            memberId: self::MEMBER,
            exchangeId: $exchange,
            executedAt: new \DateTimeImmutable(self::AT),
        );
    }
}
