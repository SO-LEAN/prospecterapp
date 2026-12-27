<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\DeliversThroughTheOutbox;
use Tests\App\Base\ReadsResources;

/**
 * The recipients of a frozen campaign: the contacts its search found once, then changed by hand only, with the right
 * to manage personal data only (ADR 0081, 0144).
 */
#[Group('api')]
class CampaignRecipientsApiTest extends ApiTestCase
{
    use DeliversThroughTheOutbox;
    use ReadsResources;

    private const string TAG = '#CAMPAIGN_152';
    private const string OTHER_TAG = '#CAMPAIGN_152_GLOBEX';

    private string $ada;
    private string $alan;
    private string $grace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
        $acme = $this->anOrganization('ACME');
        $this->requestJson('POST', '/api/organizations/'.$acme.'/tags', ['tags' => [self::TAG]]);
        $globex = $this->anOrganization('Globex');
        $this->requestJson('POST', '/api/organizations/'.$globex.'/tags', ['tags' => [self::OTHER_TAG]]);
        $this->ada = $this->aContact('Ada', 'Lovelace', $acme, 'ada@acme.test');
        $this->alan = $this->aContact('Alan', 'Turing', $globex, 'alan@globex.test');
        $this->grace = $this->aContact('Grace', 'Hopper', $globex);
    }

    protected function tearDown(): void
    {
        $this->deliverAsTheTestsDo();
        parent::tearDown();
    }

    public function testAFrozenCampaignKeepsTheContactsItsSearchFoundToHandle(): void
    {
        $draft = $this->requestJson('POST', '/api/campaigns', $this->aCampaign());
        $id = self::stringAt($draft, 'id');
        $this->assertSame(['href' => '/api/campaigns/'.$id.'/freeze', 'method' => 'POST'], self::valueAt($draft, '_links', 'freeze'));

        $frozen = $this->requestJson('POST', '/api/campaigns/'.$id.'/freeze');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(['frozen', 1], [$frozen['status'], $frozen['targeted']]);
        $self = '/api/campaigns/'.$id;
        $this->assertSame([
            'self' => ['href' => $self, 'method' => 'GET'],
            'revise' => ['href' => $self, 'method' => 'PATCH'],
            'discard' => ['href' => $self, 'method' => 'DELETE'],
            'addRecipient' => ['href' => $self.'/recipients', 'method' => 'POST'],
            'addRecipientsByTags' => ['href' => $self.'/recipients/by-tags', 'method' => 'POST'],
            'start' => ['href' => $self.'/start', 'method' => 'POST'],
            'setDailyCap' => ['href' => $self.'/daily-cap', 'method' => 'PATCH'],
            'recipients' => ['href' => $self.'/recipients', 'method' => 'GET'],
        ], self::recordAt($frozen, '_links'));
        $recipients = $this->requestJson('GET', self::stringAt($frozen, '_links', 'recipients', 'href'));
        $this->assertResponseStatusCodeSame(200);
        $this->assertSame([[$this->ada, 'Ada', 'pending']], array_map(static fn (array $recipient): array => [self::valueAt($recipient, 'contact', 'id'), self::valueAt($recipient, 'contact', 'name', 'firstName'), $recipient['status']], self::recordsAt($recipients, 'items')));
        $this->assertSame(['href' => '/api/campaigns/'.$id.'/recipients/'.$this->ada, 'method' => 'DELETE'], self::valueAt($recipients, 'items', 0, '_links', 'remove'));
    }

    #[Group('core-rule')]
    public function testFrozenItNoLongerFollowsTheTags(): void
    {
        $id = $this->aFrozenCampaign();
        $this->requestJson('POST', '/api/contacts/'.$this->alan.'/tags', ['tags' => [self::TAG]]);

        $this->assertSame([$this->ada], $this->recipientsOf($id));
    }

    public function testFrozenItsSearchNoLongerChangesButItsNameAndItsMessageDo(): void
    {
        $id = $this->aFrozenCampaign();

        $problem = $this->requestJson('PATCH', '/api/campaigns/'.$id, [...$this->aCampaign(), 'tags' => ['#AUTRE']]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame([['tags'], 'frozenSearch'], [$this->violatedFields($problem), $problem['reason']]);

        $revised = $this->requestJson('PATCH', '/api/campaigns/'.$id, [...$this->aCampaign(), 'name' => 'Relance de l’hiver', 'message' => 'Bonsoir {firstName}']);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(['Relance de l’hiver', 'Bonsoir {firstName}', 'frozen'], [$revised['name'], $revised['message'], $revised['status']]);
    }

    public function testRecipientsAreAddedByTagsOrChosenEachOnce(): void
    {
        $id = $this->aFrozenCampaign();

        $campaign = $this->requestJson('POST', '/api/campaigns/'.$id.'/recipients/by-tags', ['tags' => [self::OTHER_TAG]]);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(2, $campaign['targeted']);
        $this->assertEqualsCanonicalizing([$this->ada, $this->alan], $this->recipientsOf($id));

        $this->requestJson('POST', '/api/campaigns/'.$id.'/recipients', ['contactId' => $this->alan]);

        $this->assertResponseStatusCodeSame(200);
        $this->assertCount(2, $this->recipientsOf($id));
    }

    public function testAContactWithoutTheMeansOfTheChannelIsNotAdded(): void
    {
        $id = $this->aFrozenCampaign();

        $problem = $this->requestJson('POST', '/api/campaigns/'.$id.'/recipients', ['contactId' => $this->grace]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['unreachableContact', ['contact' => 'Grace Hopper', 'channel' => 'email']], [$problem['reason'], self::valueAt($problem, 'violations', 0, 'context')]);
    }

    public function testAPersonWhoIsNoContactOfTheAccountIsNotAdded(): void
    {
        $problem = $this->requestJson('POST', '/api/campaigns/'.$this->aFrozenCampaign().'/recipients', ['contactId' => self::newIdentity()]);

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('unknownContact', $problem['reason']);
    }

    public function testARecipientIsTakenOffButNeverTheLast(): void
    {
        $id = $this->aFrozenCampaign();
        $this->requestJson('POST', '/api/campaigns/'.$id.'/recipients', ['contactId' => $this->alan]);

        $this->requestJson('DELETE', '/api/campaigns/'.$id.'/recipients/'.$this->alan);

        $this->assertResponseStatusCodeSame(204);
        $this->assertSame([$this->ada], $this->recipientsOf($id));
        $this->assertSame('campaignWithoutRecipient', $this->requestJson('DELETE', '/api/campaigns/'.$id.'/recipients/'.$this->ada)['reason']);
        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('unknownRecipient', $this->requestJson('DELETE', '/api/campaigns/'.$id.'/recipients/'.$this->grace)['reason']);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testAContactForgottenLeavesTheFrozenCampaigns(): void
    {
        $id = $this->aFrozenCampaign();
        $this->requestJson('POST', '/api/campaigns/'.$id.'/recipients', ['contactId' => $this->alan]);

        $this->requestJson('DELETE', '/api/contacts/'.$this->alan);

        $this->assertSame([$this->ada], $this->recipientsOf($id));
    }

    public function testARecipientWhoseContactWasJustErasedIsLeftOutBeforeCampaignsForgetsThem(): void
    {
        $id = $this->aFrozenCampaign();
        $this->requestJson('POST', '/api/campaigns/'.$id.'/recipients', ['contactId' => $this->alan]);
        $this->deliverThroughTheOutbox();

        $this->requestJson('DELETE', '/api/contacts/'.$this->alan);

        $this->assertSame([$this->ada], $this->recipientsOf($id));
    }

    public function testACampaignTargetingNobodyIsNotFrozen(): void
    {
        $id = self::stringAt($this->requestJson('POST', '/api/campaigns', [...$this->aCampaign(), 'tags' => ['#PERSONNE']]), 'id');

        $problem = $this->requestJson('POST', '/api/campaigns/'.$id.'/freeze');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('campaignWithoutRecipient', $problem['reason']);
    }

    public function testTheRecipientsOfADraftDoNotChangeByHand(): void
    {
        $draft = $this->requestJson('POST', '/api/campaigns', $this->aCampaign());
        $this->assertArrayNotHasKey('addRecipient', self::recordAt($draft, '_links'));

        $this->requestJson('POST', '/api/campaigns/'.self::stringAt($draft, 'id').'/recipients', ['contactId' => $this->alan]);

        $this->assertResponseStatusCodeSame(409);
    }

    private function aFrozenCampaign(): string
    {
        $id = self::stringAt($this->requestJson('POST', '/api/campaigns', $this->aCampaign()), 'id');
        $this->requestJson('POST', '/api/campaigns/'.$id.'/freeze');
        $this->assertResponseStatusCodeSame(200);

        return $id;
    }

    /**
     * @return list<string>
     */
    private function recipientsOf(string $id): array
    {
        return array_map(static fn (array $recipient): string => self::stringAt($recipient, 'contact', 'id'), self::recordsAt($this->requestJson('GET', '/api/campaigns/'.$id.'/recipients'), 'items'));
    }

    private function aContact(string $firstName, string $lastName, string $organization, ?string $email = null): string
    {
        return self::stringAt($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => $firstName, 'lastName' => $lastName], 'contactDetails' => ['email' => $email], 'organizationIds' => [$organization]]), 'id');
    }

    private function anOrganization(string $corporateName): string
    {
        return self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => $corporateName]]), 'id');
    }

    /**
     * @return array<string, mixed>
     */
    private function aCampaign(): array
    {
        return ['name' => 'Relance ESN', 'channel' => 'email', 'tags' => [self::TAG], 'message' => 'Bonjour {firstName}', 'subject' => null];
    }
}
