<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * An exchange linked to an opportunity's timeline and unlinked from it through the API.
 */
class OpportunityExchangesApiTest extends ApiTestCase
{
    use ReadsResources;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    public function testAnExchangeIsLinkedToAnOpportunityThenUnlinked(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $opportunity = $this->anOpportunityWith($safran, 'Audit SI 2027');
        $exchange = $this->aCallWith($safran);

        $linked = $this->requestJson('POST', sprintf('/api/opportunities/%s/exchanges/%s', $opportunity, $exchange));

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame([[
            'id' => $exchange,
            '_links' => [
                'self' => ['href' => '/api/exchanges/'.$exchange, 'method' => 'GET'],
                'unlink' => ['href' => sprintf('/api/opportunities/%s/exchanges/%s', $opportunity, $exchange), 'method' => 'DELETE'],
            ],
        ]], $linked['exchanges']);

        $unlinked = $this->requestJson('DELETE', sprintf('/api/opportunities/%s/exchanges/%s', $opportunity, $exchange));

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame([], $unlinked['exchanges']);
    }

    public function testAnExchangeOfAnotherOrganizationIsRefused(): void
    {
        $opportunity = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');
        $exchange = $this->aCallWith($this->anOrganization('Kiabi SAS'));

        $refused = $this->requestJson('POST', sprintf('/api/opportunities/%s/exchanges/%s', $opportunity, $exchange));

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['exchangeOfAnotherOrganization', 'exchangeId', ['exchange' => $exchange]], [$refused['reason'], self::valueAt($refused, 'violations', 0, 'propertyPath'), self::valueAt($refused, 'violations', 0, 'context')]);
    }

    public function testAnUnknownExchangeIsNotFound(): void
    {
        $opportunity = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');

        $refused = $this->requestJson('POST', sprintf('/api/opportunities/%s/exchanges/%s', $opportunity, self::newIdentity()));

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('unknownExchange', $refused['reason']);
    }

    public function testAnExchangeListsItsOrganizationsOpportunitiesAndWhetherEachShowsIt(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $audit = $this->anOpportunityWith($safran, 'Audit SI 2027');
        $tma = $this->anOpportunityWith($safran, 'TMA 2027');
        $this->anOpportunityWith($this->anOrganization('Kiabi SAS'), 'Refonte');
        $exchange = $this->aCallWith($safran);
        $this->requestJson('POST', sprintf('/api/opportunities/%s/exchanges/%s', $audit, $exchange));

        $opportunities = self::recordsAt($this->requestJson('GET', '/api/exchanges/'.$exchange), 'opportunities');

        $this->assertSame([
            [
                'id' => $audit,
                'name' => 'Audit SI 2027',
                'outcome' => null,
                'linked' => true,
                '_links' => [
                    'self' => ['href' => '/api/opportunities/'.$audit, 'method' => 'GET'],
                    'unlink' => ['href' => sprintf('/api/opportunities/%s/exchanges/%s', $audit, $exchange), 'method' => 'DELETE'],
                ],
            ],
            [
                'id' => $tma,
                'name' => 'TMA 2027',
                'outcome' => null,
                'linked' => false,
                '_links' => [
                    'self' => ['href' => '/api/opportunities/'.$tma, 'method' => 'GET'],
                    'link' => ['href' => sprintf('/api/opportunities/%s/exchanges/%s', $tma, $exchange), 'method' => 'POST'],
                ],
            ],
        ], $opportunities);
    }

    #[DataProvider('changesToTheExchanges')]
    public function testAnotherAccountsMemberMayNotChangeTheExchangesOfAnOpportunity(string $method): void
    {
        $safran = $this->anOrganization('Safran SA');
        $opportunity = $this->anOpportunityWith($safran, 'Audit SI 2027');
        $exchange = $this->aCallWith($safran);
        $this->login($this->aMemberOfAnotherAccount('the other prospector'));

        $problem = $this->requestJson($method, sprintf('/api/opportunities/%s/exchanges/%s', $opportunity, $exchange));

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('unknownOpportunity', $problem['reason'] ?? null);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function changesToTheExchanges(): iterable
    {
        yield 'link' => ['POST'];
        yield 'unlink' => ['DELETE'];
    }

    private function anOpportunityWith(string $organization, string $name): string
    {
        return self::stringAt($this->requestJson('POST', '/api/opportunities', ['name' => $name, 'organizationId' => $organization]), 'id');
    }

    private function aCallWith(string $organization): string
    {
        $timeline = $this->requestJson('POST', '/api/organizations/'.$organization.'/exchanges', ['exchange' => ['channel' => 'call', 'direction' => 'outbound', 'occurredAt' => '2026-10-14T16:00:00+00:00']]);

        return self::stringAt($timeline, 'items', 0, 'exchange', 'id');
    }

    private function anOrganization(string $name): string
    {
        return self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => $name]]), 'id');
    }
}
