<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use App\Demo\DemoData;
use App\Prospecting\Persistence\FollowUpKeys;
use App\Shared\Typed;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * `app:follow-ups:rebuild` recomputes the follow-up of every organization, in every account, from its exchanges and
 * its to-dos. It gives one to the organizations prospected before the follow-ups were kept.
 */
class RebuildFollowUpsCommandTest extends ApiTestCase
{
    use ReadsResources;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    public function testAnOrganizationWithoutItsFollowUpGetsItBack(): void
    {
        $acme = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']]), 'id');
        $this->requestJson('POST', '/api/organizations/'.$acme.'/exchanges', ['exchange' => ['channel' => 'call', 'direction' => 'outbound', 'occurredAt' => '2026-10-10T09:00:00+00:00']]);
        self::tableOf('prospecting')->batch([], [[FollowUpKeys::ofAccount(DemoData::SOLEAN_IT), FollowUpKeys::organization($acme)]]);

        $this->assertStringContainsString('The follow-ups of 2 organization(s) are rebuilt', $this->rebuild(), 'Babbage & Co, of the demonstration, and ACME');

        $this->assertSame(['at' => '2026-10-10T09:00:00+00:00', 'channel' => 'call'], self::valueAt($this->requestJson('GET', '/api/organizations?q=acme&order=lastExchangeAscending'), 'items', 0, 'followUp', 'lastExchange'));
    }

    private function rebuild(): string
    {
        $tester = new CommandTester(new Application($this->client->getKernel())->find('app:follow-ups:rebuild'));
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();

        return Typed::string(preg_replace('/\s+/', ' ', $tester->getDisplay()));
    }
}
