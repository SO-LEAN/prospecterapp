<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Agenda\NamedHeldExchange;
use Prospecter\Core\Prospecting\Application\Port\NamedHeldExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

class DynamoNamedHeldExchangeRetrieverTest extends ApiTestCase
{
    private const string NOW = '2026-11-23 10:00 UTC';
    private const string STARTS_AT = '2026-11-24 08:00 UTC';

    public function testAnExchangeComesWithTheNamesOfTheOrganizationsStillKeepingIt(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $acme = $this->prospect($accountId, new LegalIdentity('ACME', 'SAS'));
        $gone = new OrganizationId(self::newIdentity());
        $globex = $this->prospect($accountId, new LegalIdentity(form: 'SARL'), new ContactDetails(new Email('globex@example.com')));
        $exchange = $this->plannedWith($accountId, $acme, $gone, $globex);

        $named = self::service(NamedHeldExchangeRetriever::class)->ofIds($accountId, [$exchange]);

        $this->assertSame([[$acme->value => 'ACME', $globex->value => 'SARL']], self::organizationsOf($named));
    }

    public function testAnExchangeNoKnownOrganizationKeepsAnyMoreIsLeftOut(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $exchange = $this->plannedWith($accountId, new OrganizationId(self::newIdentity()));

        $this->assertSame([], self::service(NamedHeldExchangeRetriever::class)->ofIds($accountId, [$exchange]));
    }

    public function testAnExchangeWithAContactToAttachComesWithoutAnOrganization(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $exchange = $this->plannedWith($accountId);

        $this->assertSame([[]], self::organizationsOf(self::service(NamedHeldExchangeRetriever::class)->ofIds($accountId, [$exchange])));
    }

    public function testThePlannedExchangesComeWithTheNamesOfTheirOrganizations(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $holder = new MemberId(self::newIdentity());
        $acme = $this->prospect($accountId, new LegalIdentity('ACME'));
        $this->plannedBy($holder, $accountId, $acme);
        $this->plannedBy($holder, $accountId, new OrganizationId(self::newIdentity()));

        $named = self::service(NamedHeldExchangeRetriever::class)->plannedBy($accountId, $holder, new \DateTimeImmutable(self::NOW));

        $this->assertSame([[$acme->value => 'ACME']], self::organizationsOf($named));
    }

    private function prospect(AccountId $accountId, LegalIdentity $identity, ContactDetails $details = new ContactDetails()): OrganizationId
    {
        $organization = Organization::prospectedBy(new Gesture($accountId, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::NOW)), new OrganizationId(self::newIdentity()), new StartingPoint($identity, $details));
        self::service(OrganizationRepository::class)->save($organization);

        return $organization->id();
    }

    private function plannedWith(AccountId $accountId, OrganizationId ...$organizations): ExchangeId
    {
        return $this->plannedBy(new MemberId(self::newIdentity()), $accountId, ...$organizations);
    }

    private function plannedBy(MemberId $holder, AccountId $accountId, OrganizationId ...$organizations): ExchangeId
    {
        $exchange = Exchange::planned(new Gesture($accountId, $holder, new \DateTimeImmutable(self::NOW)), new ExchangeId(self::newIdentity()), new ContactCorrespondent(new ContactId(self::newIdentity()), array_values($organizations)), ExchangeFacts::planned(Channel::Call, new \DateTimeImmutable(self::STARTS_AT), Duration::inMinutes(15), null));
        self::service(ExchangeRepository::class)->save($exchange);

        return $exchange->id();
    }

    /**
     * @param list<NamedHeldExchange> $named
     *
     * @return list<array<string, string>>
     */
    private static function organizationsOf(array $named): array
    {
        return array_map(static fn (NamedHeldExchange $exchange): array => $exchange->organizations, $named);
    }
}
