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
use Prospecter\Core\Sales\Domain\Model\ExchangeId as SalesExchangeId;
use Prospecter\Core\Sales\Domain\Model\OrganizationId as SalesOrganizationId;
use Prospecter\Core\Sales\Domain\Port\LinkableExchanges;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/** An opportunity's timeline shows an exchange kept for an organization it involves, as Prospecting says (ADR 0263). */
class ProspectingLinkableExchangesTest extends ApiTestCase
{
    public function testAnExchangeGivesEveryOrganizationThatKeepsIt(): void
    {
        $account = new AccountId(self::newIdentity());
        $safran = $this->prospectedBy($account, 'Safran SA');
        $alten = $this->prospectedBy($account, 'Alten');
        $exchange = $this->notedFor($account, [$safran, $alten]);

        $linkable = self::service(LinkableExchanges::class)->exchange($account, new SalesExchangeId($exchange));

        $this->assertSame(
            [$exchange, [$safran->value, $alten->value]],
            [$linkable?->id->value, array_map(static fn (SalesOrganizationId $organization): string => $organization->value, $linkable->organizations ?? [])],
        );
    }

    public function testAnotherAccountsExchangeIsNotLinkable(): void
    {
        $account = new AccountId(self::newIdentity());
        $exchange = $this->notedFor($account, [$this->prospectedBy($account, 'Safran SA')]);

        $this->assertNull(self::service(LinkableExchanges::class)->exchange(new AccountId(self::newIdentity()), new SalesExchangeId($exchange)));
    }

    /**
     * @param list<OrganizationId> $organizations
     */
    private function notedFor(AccountId $account, array $organizations): string
    {
        $gesture = new Gesture($account, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $exchange = Exchange::noted($gesture, new ExchangeId(self::newIdentity()), new ContactCorrespondent(new ContactId(self::newIdentity()), $organizations), Noting::of(new ExchangeFacts(Channel::Call, Direction::Outbound, new \DateTimeImmutable('2026-10-10 09:00 UTC')), ExchangeStatus::Done));
        self::service(ExchangeRepository::class)->save($exchange);

        return $exchange->id()->value;
    }

    private function prospectedBy(AccountId $account, string $name): OrganizationId
    {
        $gesture = new Gesture($account, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $organization = Organization::prospectedBy($gesture, new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity($name), new ContactDetails()));
        self::service(OrganizationRepository::class)->save($organization);

        return $organization->id();
    }
}
