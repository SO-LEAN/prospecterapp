<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Reporting\Application\RebuildFigures\RebuildFigures;
use Prospecter\Core\Reporting\Application\RebuildFigures\RebuildFiguresHandler;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

#[Group('api')]
class OrganizationsToLocateApiTest extends ApiTestCase
{
    use ReadsResources;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
        $this->login();
    }

    public function testTheOrganizationsToLocateComeWithTheFigureReportingKeeps(): void
    {
        self::service(RebuildFiguresHandler::class)(new RebuildFigures());
        $nowhere = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Nowhere Ltd']]), 'id');
        $stats = self::recordAt($this->requestJson('GET', '/api/dashboard'), 'stats');

        $toLocate = $this->requestJson('GET', '/api/organizations-to-locate');

        $this->assertResponseIsSuccessful();
        $this->assertSame(self::intAt($stats, 'activeOrganizations') - self::intAt($stats, 'locatedOrganizations'), $toLocate['count']);
        $this->assertSame(['id' => $nowhere, 'name' => 'Nowhere Ltd'], array_intersect_key(self::recordAt($toLocate, 'items', 0), ['id' => true, 'name' => true]));
        $this->assertSame(['href' => '/api/organizations/'.$nowhere, 'method' => 'GET'], self::valueAt($toLocate, 'items', 0, '_links', 'self'));
        $this->assertSame(['self' => ['href' => '/api/organizations-to-locate', 'method' => 'GET']], $toLocate['_links']);
    }

    public function testTheNextSliceIsReachedByTheLinkNext(): void
    {
        $created = array_map(static fn (int $number): string => sprintf('Nowhere %02d', $number), range(1, 21));

        foreach ($created as $name) {
            $this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => $name]]);
        }

        $slice = $this->requestJson('GET', '/api/organizations-to-locate');
        $names = array_column(self::recordsAt($slice, 'items'), 'name');

        while (array_key_exists('next', self::recordAt($slice, '_links'))) {
            $slice = $this->requestJson('GET', self::stringAt($slice, '_links', 'next', 'href'));
            $names = [...$names, ...array_column(self::recordsAt($slice, 'items'), 'name')];
        }

        $this->assertCount(20, self::recordsAt($this->requestJson('GET', '/api/organizations-to-locate'), 'items'));
        $this->assertSame(array_reverse($created), array_slice($names, 0, 21));
        $this->assertNotContains('Babbage & Co SAS', $names, 'a located organization is not to locate');
    }
}
