<?php

declare(strict_types=1);

namespace Tests\App\Campaigns;

use App\Shared\Typed;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;

/**
 * `app:campaign:erase <account> <id>` erases an account's campaign whatever its status. The operations run it to clean
 * up a test or on a person's request, because the application never deletes a started campaign.
 */
class EraseCampaignCommandTest extends ApiTestCase
{
    private const string TAG = '#CAMPAIGN_153_ERASE';

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    public function testAStartedCampaignIsErased(): void
    {
        $id = $this->aStartedCampaign();

        $tester = $this->erase($this->accountOfTheFixtures()->value, $id);

        $tester->assertCommandIsSuccessful();
        $this->assertStringContainsString($id, $tester->getDisplay());
        $this->requestJson('GET', '/api/campaigns/'.$id);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testAnUnknownCampaignIsSaidSo(): void
    {
        $unknown = self::newIdentity();

        $tester = $this->erase($this->accountOfTheFixtures()->value, $unknown);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertStringContainsString(sprintf('Campaign %s not found', $unknown), $tester->getDisplay());
    }

    public function testACampaignOfAnotherAccountIsSaidUnknown(): void
    {
        $id = $this->aStartedCampaign();

        $tester = $this->erase(self::newIdentity(), $id);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertStringContainsString(sprintf('Campaign %s not found', $id), $tester->getDisplay());
        $this->requestJson('GET', '/api/campaigns/'.$id);
        $this->assertResponseStatusCodeSame(200);
    }

    private function erase(string $account, string $id): CommandTester
    {
        $tester = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:campaign:erase'));
        $tester->execute(['account' => $account, 'id' => $id]);

        return $tester;
    }

    private function aStartedCampaign(): string
    {
        $organization = Typed::string($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']])['id']);
        $this->requestJson('POST', '/api/organizations/'.$organization.'/tags', ['tags' => [self::TAG]]);
        $this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Ada', 'lastName' => 'Lovelace'], 'contactDetails' => ['email' => 'ada@acme.test'], 'organizationIds' => [$organization]]);
        $id = Typed::string($this->requestJson('POST', '/api/campaigns', ['name' => 'Relance', 'channel' => 'email', 'tags' => [self::TAG], 'message' => 'Bonjour', 'subject' => null])['id']);
        $this->requestJson('POST', '/api/campaigns/'.$id.'/freeze');
        $this->requestJson('POST', '/api/campaigns/'.$id.'/start');
        $this->assertResponseStatusCodeSame(200);

        return $id;
    }
}
