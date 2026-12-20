<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\DeliversThroughTheOutbox;
use Tests\App\Base\ReadsResources;

/**
 * A recipient processed links the exchange noted for them, and the exchange its campaign (ADR 0145); erasing that
 * exchange brings the recipient back to handle, an ended campaign led again (ADR 0152).
 */
#[Group('api')]
class CampaignExchangesApiTest extends ApiTestCase
{
    use DeliversThroughTheOutbox;
    use ReadsResources;

    private const string TAG = '#CAMPAIGN_155';

    private string $organization;
    private string $ada;
    private string $alan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
        $this->organization = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']]), 'id');
        $this->requestJson('POST', '/api/organizations/'.$this->organization.'/tags', ['tags' => [self::TAG]]);
        $this->ada = $this->aContactOf($this->organization, 'Ada', 'Lovelace', 'ada@acme.test');
        $this->alan = $this->aContactOf($this->organization, 'Alan', 'Turing', 'alan@acme.test');
    }

    protected function tearDown(): void
    {
        $this->deliverAsTheTestsDo();
        parent::tearDown();
    }

    public function testARecipientProcessedLinksTheExchangeNotedForThem(): void
    {
        $campaign = $this->aStartedCampaign();

        $exchange = $this->anExchangeNotedFor($campaign, $this->ada);

        $this->assertSame(['exchange' => ['href' => $exchange, 'method' => 'GET']], $this->recipient($campaign, $this->ada)['_links']);
    }

    public function testTheExchangeOfARecipientNamesItsCampaignAndLinksIt(): void
    {
        $campaign = $this->aStartedCampaign();

        $exchange = $this->requestJson('GET', $this->anExchangeNotedFor($campaign, $this->ada));

        $this->assertSame([['id' => $campaign, 'name' => 'Relance'], ['href' => '/api/campaigns/'.$campaign, 'method' => 'GET']], [$exchange['campaign'], self::valueAt($exchange, '_links', 'campaign')]);
    }

    public function testAnAdministratorGoesFromTheRecipientToTheExchangeAndBack(): void
    {
        $campaign = $this->aStartedCampaign();
        $path = $this->anExchangeNotedFor($campaign, $this->ada);
        $this->login($this->aMemberOfTheFixtures('administrator', Role::Prospector, Role::Admin));

        $this->assertSame($path, self::valueAt($this->recipient($campaign, $this->ada), '_links', 'exchange', 'href'));
        $this->assertSame('/api/campaigns/'.$campaign, self::valueAt($this->requestJson('GET', $path), '_links', 'campaign', 'href'));
    }

    public function testWithoutTheRightToManagePersonalDataTheExchangeNamesItsCampaignWithoutLinkingIt(): void
    {
        $campaign = $this->aStartedCampaign();
        $path = $this->anExchangeNotedFor($campaign, $this->ada);
        $this->login($this->aMemberOfTheFixtures('prospector-without-the-right', Role::User, Role::Prospector));

        $exchange = $this->requestJson('GET', $path);

        $this->assertSame(['id' => $campaign, 'name' => 'Relance'], $exchange['campaign']);
        $this->assertArrayNotHasKey('campaign', self::recordAt($exchange, '_links'));
    }

    public function testAnExchangeOfACampaignErasedByTheOperationsForgetsItsCampaign(): void
    {
        $campaign = $this->aStartedCampaign();
        $path = $this->anExchangeNotedFor($campaign, $this->ada);
        $this->eraseByTheOperations($campaign);

        $exchange = $this->requestJson('GET', $path);

        $this->assertNull($exchange['campaign'] ?? null);
        $this->assertArrayNotHasKey('campaign', self::recordAt($exchange, '_links'));
    }

    public function testErasingTheExchangeOfARecipientBringsThemBackToHandleAndLeadsAnEndedCampaignAgain(): void
    {
        $campaign = $this->aStartedCampaign();
        $path = $this->anExchangeNotedFor($campaign, $this->ada);
        $this->requestJson('POST', '/api/campaigns/'.$campaign.'/recipients/'.$this->alan.'/dismissal', []);
        $this->assertSame('ended', $this->requestJson('GET', '/api/campaigns/'.$campaign)['status']);

        $this->requestJson('DELETE', $path);

        $this->assertResponseStatusCodeSame(204);
        $recipient = $this->recipient($campaign, $this->ada);
        $this->assertSame(['pending', ['noteExchange', 'dismiss']], [$recipient['status'], array_keys(self::recordAt($recipient, '_links'))]);
        $read = $this->requestJson('GET', '/api/campaigns/'.$campaign);
        $this->assertSame(['started', null, ['processed' => 0, 'dismissed' => 1]], [$read['status'], $read['endedAt'] ?? null, $read['progress']]);
    }

    public function testAnExchangeOfATimelineLinksItsCampaign(): void
    {
        $campaign = $this->aStartedCampaign();
        $this->anExchangeNotedFor($campaign, $this->ada);

        $this->assertSame(['href' => '/api/campaigns/'.$campaign, 'method' => 'GET'], self::valueAt($this->inTheTimelineOf($this->ada), '_links', 'campaign'));
    }

    public function testWithoutTheRightToManagePersonalDataAnExchangeOfATimelineLinksNoCampaign(): void
    {
        $campaign = $this->aStartedCampaign();
        $this->anExchangeNotedFor($campaign, $this->ada);
        $this->login($this->aMemberOfTheFixtures('prospector-without-the-right', Role::User, Role::Prospector));

        $exchange = $this->inTheTimelineOf($this->ada);

        $this->assertSame(['id' => $campaign, 'name' => 'Relance'], $exchange['campaign']);
        $this->assertArrayNotHasKey('campaign', self::recordAt($exchange, '_links'));
    }

    public function testAnExchangeOfATimelineLinksNoCampaignOnceErased(): void
    {
        $campaign = $this->aStartedCampaign();
        $this->anExchangeNotedFor($campaign, $this->ada);
        $this->eraseByTheOperations($campaign);

        $this->assertArrayNotHasKey('campaign', self::recordAt($this->inTheTimelineOf($this->ada), '_links'));
    }

    public function testAnExchangeOfAnOrganizationTimelineNamesItsCampaignAndLinksIt(): void
    {
        $campaign = $this->aStartedCampaign();
        $this->anExchangeNotedFor($campaign, $this->ada);

        $exchange = self::recordAt($this->requestJson('GET', '/api/organizations/'.$this->organization.'/exchanges'), 'items', 0, 'exchange');

        $this->assertSame([['id' => $campaign, 'name' => 'Relance'], ['href' => '/api/campaigns/'.$campaign, 'method' => 'GET']], [$exchange['campaign'], self::valueAt($exchange, '_links', 'campaign')]);
    }

    public function testAnExchangeOfATimelineShowsACampaignErasedSinceUnnamedAndUnlinked(): void
    {
        $campaign = $this->aStartedCampaign();
        $this->anExchangeNotedFor($campaign, $this->ada);
        $this->eraseBeforeItsExchangesForgetIt($campaign);

        $exchange = $this->inTheTimelineOf($this->ada);

        $this->assertSame(['id' => $campaign, 'name' => null], $exchange['campaign']);
        $this->assertArrayNotHasKey('campaign', self::recordAt($exchange, '_links'));
    }

    public function testAnExchangeShowsACampaignErasedSinceUnnamedAndUnlinked(): void
    {
        $campaign = $this->aStartedCampaign();
        $path = $this->anExchangeNotedFor($campaign, $this->ada);
        $this->eraseBeforeItsExchangesForgetIt($campaign);

        $exchange = $this->requestJson('GET', $path);

        $this->assertSame(['id' => $campaign, 'name' => null], $exchange['campaign']);
        $this->assertArrayNotHasKey('campaign', self::recordAt($exchange, '_links'));
    }

    /**
     * @return array<string, mixed>
     */
    private function inTheTimelineOf(string $contact): array
    {
        return self::recordAt($this->requestJson('GET', '/api/contacts/'.$contact.'/exchanges'), 'items', 0);
    }

    /**
     * @return array<string, mixed>
     */
    private function recipient(string $campaign, string $contact): array
    {
        $recipients = self::recordsAt($this->requestJson('GET', '/api/campaigns/'.$campaign.'/recipients'), 'items');

        return array_find($recipients, static fn (array $recipient): bool => $contact === self::valueAt($recipient, 'contact', 'id')) ?? throw new \LogicException('No such recipient');
    }

    private function anExchangeNotedFor(string $campaign, string $contact): string
    {
        $this->requestJson('POST', '/api/campaigns/'.$campaign.'/recipients/'.$contact.'/exchanges', ['occurredAt' => '2026-10-10T09:00:00+00:00', 'text' => 'Relancée']);
        $this->assertResponseStatusCodeSame(201);

        return (string) $this->client->getResponse()->headers->get('Location');
    }

    private function aStartedCampaign(): string
    {
        $id = self::stringAt($this->requestJson('POST', '/api/campaigns', ['name' => 'Relance', 'channel' => 'email', 'tags' => [self::TAG], 'message' => 'Bonjour {firstName}', 'subject' => 'Une question']), 'id');
        $this->requestJson('POST', '/api/campaigns/'.$id.'/freeze');
        $this->requestJson('POST', '/api/campaigns/'.$id.'/start');
        $this->assertResponseStatusCodeSame(200);

        return $id;
    }

    private function aContactOf(string $organization, string $firstName, string $lastName, string $email): string
    {
        return self::stringAt($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => $firstName, 'lastName' => $lastName], 'contactDetails' => ['email' => $email], 'organizationIds' => [$organization]]), 'id');
    }

    /**
     * The erasure stays in the outbox, so the exchanges still keep the campaign's id that Campaigns no longer names.
     */
    private function eraseBeforeItsExchangesForgetIt(string $campaign): void
    {
        $this->deliverThroughTheOutbox();
        $this->eraseByTheOperations($campaign);
    }

    private function eraseByTheOperations(string $campaign): void
    {
        new CommandTester(new Application($this->client->getKernel())->find('app:campaign:erase'))->execute(['account' => $this->accountOfTheFixtures()->value, 'id' => $campaign]);
    }
}
