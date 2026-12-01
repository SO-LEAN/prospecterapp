<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Port\ExchangeIdsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\Noting;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The ids of the exchanges a fact concerns, read from the items the repository writes, without restoring the
 * exchanges (ADR 0088).
 */
class DynamoExchangeIdsRetrieverTest extends ApiTestCase
{
    private const string AT = '2026-11-25 09:00 UTC';

    private Prospector $prospector;
    private ContactId $contact;
    private OrganizationId $acme;
    private OrganizationId $group;
    private int $logged = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $this->contact = new ContactId(self::newIdentity());
        $this->acme = new OrganizationId(self::newIdentity());
        $this->group = new OrganizationId(self::newIdentity());
    }

    public function testTheExchangesWithAContactAreThoseOfItsAccountsTimeline(): void
    {
        $first = $this->withTheContact($this->acme);
        $second = $this->withTheContact($this->group);
        $this->withTheOrganization($this->acme);
        $this->withTheContact($this->acme, new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())));

        $ids = self::service(ExchangeIdsRetriever::class)->withContact($this->contact, $this->prospector->accountId);

        $this->assertEqualsCanonicalizing([$first->id()->value, $second->id()->value], $ids);
    }

    public function testTheExchangesKeptForAnOrganizationAreThoseWithItAndWithItsContacts(): void
    {
        $withTheContact = $this->withTheContact($this->acme);
        $withTheOrganization = $this->withTheOrganization($this->acme);
        $this->withTheContact($this->group);

        $ids = self::service(ExchangeIdsRetriever::class)->keptFor($this->acme);

        $this->assertEqualsCanonicalizing([$withTheContact->id()->value, $withTheOrganization->id()->value], $ids);
    }

    private function withTheContact(OrganizationId $keptFor, ?Prospector $prospector = null): Exchange
    {
        $prospector ??= $this->prospector;

        return $this->saved(Exchange::noted($this->gesture($prospector), new ExchangeId(self::newIdentity()), new ContactCorrespondent($this->contact, [$keptFor]), $this->noting()));
    }

    private function withTheOrganization(OrganizationId $organization): Exchange
    {
        return $this->saved(Exchange::noted($this->gesture($this->prospector), new ExchangeId(self::newIdentity()), new OrganizationCorrespondent($organization), $this->noting()));
    }

    private function gesture(Prospector $prospector): Gesture
    {
        return new Gesture($prospector->accountId, $prospector->id, new \DateTimeImmutable(self::AT));
    }

    /**
     * Each exchange happens a minute after the one before, so that no two share a fingerprint (ADR 0166).
     */
    private function noting(): Noting
    {
        $occurredAt = new \DateTimeImmutable(self::AT)->modify(sprintf('-%d minutes', ++$this->logged));

        return Noting::of(new ExchangeFacts(Channel::Call, Direction::Inbound, $occurredAt), ExchangeStatus::Done);
    }

    private function saved(Exchange $exchange): Exchange
    {
        self::service(ExchangeRepository::class)->save($exchange);

        return $exchange;
    }
}
