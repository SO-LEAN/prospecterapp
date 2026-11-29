<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Shared\Typed;
use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * A call that matches no API route gets a problem+json, like every other API error, whatever it accepts.
 */
#[Group('api')]
class UnroutedRequestApiTest extends ApiTestCase
{
    use ReadsResources;

    public function testAnUnknownRouteIsNotFound(): void
    {
        $this->client->request('PATCH', '/api/me/sign-in/password');

        $this->assertResponseStatusCodeSame(404);
        $this->assertResponseHeaderSame('Content-Type', 'application/problem+json');
        $this->assertSame(['title' => 'Not Found', 'status' => 404, 'detail' => 'No route answers this path.', 'violations' => [], 'type' => 'about:blank', 'reason' => null], $this->problem());
    }

    public function testAMethodTheRouteDoesNotAcceptIsNotAllowed(): void
    {
        $this->client->request('PATCH', '/api/me');

        $this->assertResponseStatusCodeSame(405);
        $this->assertResponseHeaderSame('Content-Type', 'application/problem+json');
        $this->assertResponseHeaderSame('Allow', 'GET');
        $this->assertSame(['title' => 'Method Not Allowed', 'status' => 405, 'detail' => 'This route does not accept this method.', 'violations' => [], 'type' => 'about:blank', 'reason' => null], $this->problem());
    }

    public function testAQueryARouteRefusesKeepsItsViolations(): void
    {
        $this->login();

        $this->client->request('GET', '/api/organizations?q='.str_repeat('a', 101));

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame(['q'], array_column(self::arrayAt(self::record($this->problem()), 'violations'), 'propertyPath'));
    }

    public function testAnUnknownPathOutsideTheApiIsLeftToSymfony(): void
    {
        $this->client->request('GET', '/no-such-page');

        $this->assertResponseStatusCodeSame(404);
        $this->assertResponseHeaderNotSame('Content-Type', 'application/problem+json');
    }

    private function problem(): mixed
    {
        return json_decode(Typed::string($this->client->getResponse()->getContent()), true, flags: \JSON_THROW_ON_ERROR);
    }
}
