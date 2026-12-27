<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Sales\Domain\Event\ExchangeLinked;
use Prospecter\Core\Sales\Domain\Event\ExchangeUnlinked;
use Prospecter\Core\Sales\Domain\Exception\ExchangeOfAnotherOrganization;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\Deal;
use Prospecter\Core\Sales\Domain\Model\Engagement;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\LinkableExchange;
use Prospecter\Core\Sales\Domain\Model\Opportunity;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OpportunityName;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Port\Interlocutors;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An opportunity keeps the exchanges that made it progress, each once. It takes only an exchange kept for an
 * organization it involves: the one it deals with, or its end client.
 */
final class OpportunityExchangesTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string MEMBER = '0190a1c0-0000-7000-8000-000000000002';
    private const string OPPORTUNITY = '0190a1c0-0000-7000-8000-000000000003';
    private const string ORGANIZATION = '0190a1c0-0000-7000-8000-000000000004';
    private const string OTHER_ORGANIZATION = '0190a1c0-0000-7000-8000-000000000005';
    private const string END_CLIENT = '0190a1c0-0000-7000-8000-000000000007';
    private const string EXCHANGE = '0190a1c0-0000-7000-8000-000000000006';
    private const string NOW = '2026-12-10 10:00';
    private const string LATER = '2026-12-11 09:30';

    public function testLinkingAnExchangeOfItsOrganizationRecordsWhoLinkedWhichExchangeAndWhen(): void
    {
        $opportunity = $this->anOpenOpportunity();

        $opportunity->linkExchange($this->exchangeKeptFor(self::ORGANIZATION), new MemberId(self::MEMBER), new \DateTimeImmutable(self::LATER));

        $this->assertEquals([new ExchangeLinked(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new OpportunityId(self::OPPORTUNITY), new ExchangeId(self::EXCHANGE), new \DateTimeImmutable(self::LATER))], $this->eventsOf($opportunity));
    }

    public function testLinkingAnExchangeAlreadyLinkedRecordsNothing(): void
    {
        $opportunity = $this->anOpenOpportunity();
        $opportunity->linkExchange($this->exchangeKeptFor(self::ORGANIZATION), new MemberId(self::MEMBER), new \DateTimeImmutable(self::NOW));
        $opportunity->releaseEvents();

        $opportunity->linkExchange($this->exchangeKeptFor(self::ORGANIZATION), new MemberId(self::MEMBER), new \DateTimeImmutable(self::LATER));

        $this->assertSame([[], true], [$this->eventsOf($opportunity), $opportunity->links(new ExchangeId(self::EXCHANGE))]);
    }

    public function testAnExchangeKeptForAnotherOrganizationIsRefused(): void
    {
        $opportunity = $this->anOpenOpportunity(endClient: self::END_CLIENT);

        try {
            $opportunity->linkExchange($this->exchangeKeptFor(self::OTHER_ORGANIZATION), new MemberId(self::MEMBER), new \DateTimeImmutable(self::LATER));
            $this->fail('An exchange of another organization should have been refused');
        } catch (ExchangeOfAnotherOrganization $refusal) {
            $this->assertSame(
                ['The exchange is not kept for an organization the opportunity involves', 'exchangeId', ['exchange' => self::EXCHANGE], false],
                [$refusal->getMessage(), $refusal->field, $refusal->context, $opportunity->links(new ExchangeId(self::EXCHANGE))],
            );
        }
    }

    public function testAnExchangeKeptForItsEndClientIsLinked(): void
    {
        $opportunity = $this->anOpenOpportunity(endClient: self::END_CLIENT);

        $opportunity->linkExchange($this->exchangeKeptFor(self::OTHER_ORGANIZATION, self::END_CLIENT), null, new \DateTimeImmutable(self::LATER));

        $this->assertEquals([new ExchangeLinked(new AccountId(self::ACCOUNT), null, new OpportunityId(self::OPPORTUNITY), new ExchangeId(self::EXCHANGE), new \DateTimeImmutable(self::LATER))], $this->eventsOf($opportunity));
    }

    public function testUnlinkingAnExchangeRecordsWhoUnlinkedWhichExchangeAndWhen(): void
    {
        $opportunity = $this->anOpenOpportunity();
        $opportunity->linkExchange($this->exchangeKeptFor(self::ORGANIZATION), new MemberId(self::MEMBER), new \DateTimeImmutable(self::NOW));
        $opportunity->releaseEvents();

        $opportunity->unlinkExchange(new ExchangeId(self::EXCHANGE), new MemberId(self::MEMBER), new \DateTimeImmutable(self::LATER));

        $this->assertEquals(
            [[new ExchangeUnlinked(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new OpportunityId(self::OPPORTUNITY), new ExchangeId(self::EXCHANGE), new \DateTimeImmutable(self::LATER))], false],
            [$this->eventsOf($opportunity), $opportunity->links(new ExchangeId(self::EXCHANGE))],
        );
    }

    public function testUnlinkingAnExchangeNotLinkedRecordsNothing(): void
    {
        $opportunity = $this->anOpenOpportunity();

        $opportunity->unlinkExchange(new ExchangeId(self::EXCHANGE), null, new \DateTimeImmutable(self::LATER));

        $this->assertSame([], $this->eventsOf($opportunity));
    }

    private function exchangeKeptFor(string ...$organizations): LinkableExchange
    {
        return new LinkableExchange(new ExchangeId(self::EXCHANGE), array_map(static fn (string $organization): OrganizationId => new OrganizationId($organization), array_values($organizations)));
    }

    /**
     * @return list<DomainEvent>
     */
    private function eventsOf(Opportunity $opportunity): array
    {
        return $opportunity->releaseEvents();
    }

    private function anOpenOpportunity(?string $endClient = null): Opportunity
    {
        $deal = new Deal(OpportunityName::of('Audit SI 2027'), new OrganizationId(self::ORGANIZATION), null === $endClient ? null : new OrganizationId($endClient), null, Engagement::of(null, null, null));
        $opportunity = Opportunity::open(new Gesture(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new \DateTimeImmutable(self::NOW)), new OpportunityId(self::OPPORTUNITY), $deal, $this->interlocutors());
        $opportunity->releaseEvents();

        return $opportunity;
    }

    private function interlocutors(): Interlocutors
    {
        return new class implements Interlocutors {
            public function isAContactOf(AccountId $accountId, ContactId $contact, OrganizationId $organization): bool
            {
                return false;
            }
        };
    }
}
