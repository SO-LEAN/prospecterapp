<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * A query string a route refuses answers 422, like the API's other refusals, never 404: the resource exists.
 */
#[Group('api')]
class QueryStringRefusalApiTest extends ApiTestCase
{
    use ReadsResources;

    private const string ORGANIZATION = '{organization}';

    private const string CONTACT = '{contact}';

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function routesReadingAQueryString(): iterable
    {
        yield 'organizations' => ['/api/organizations'];
        yield 'tagged organizations' => ['/api/tagged-organizations'];
        yield 'organizations to locate' => ['/api/organizations-to-locate'];
        yield 'contact timeline' => ['/api/contacts/'.self::CONTACT.'/exchanges'];
        yield 'contact upcoming exchanges' => ['/api/contacts/'.self::CONTACT.'/upcoming-exchanges'];
        yield 'contacts' => ['/api/contacts'];
        yield 'tagged contacts' => ['/api/tagged-contacts'];
        yield 'organization timeline' => ['/api/organizations/'.self::ORGANIZATION.'/exchanges'];
        yield 'organization upcoming exchanges' => ['/api/organizations/'.self::ORGANIZATION.'/upcoming-exchanges'];
        yield 'exchanges to redact' => ['/api/organizations/'.self::ORGANIZATION.'/exchanges-to-redact'];
        yield 'planned exchanges' => ['/api/me/planned-exchanges'];
    }

    #[DataProvider('routesReadingAQueryString')]
    public function testAnUnknownAttributeIsUnprocessable(string $route): void
    {
        $problem = $this->requestJson('GET', $this->resolved($route).'?limit=50');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['Validation Failed', 422, 'limit: This attribute was not expected.'], [$problem['title'], $problem['status'], $problem['detail']]);
        $this->assertSame(['limit'], array_column(self::arrayAt($problem, 'violations'), 'propertyPath'));
    }

    public function testAnInvalidValueIsUnprocessableWithItsViolation(): void
    {
        $problem = $this->requestJson('GET', '/api/organizations?q='.str_repeat('a', 101));

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['Validation Failed', 422, 'q: This value is too long. It should have 100 characters or less.'], [$problem['title'], $problem['status'], $problem['detail']]);
        $this->assertSame([['q', 'This value is too long. It should have 100 characters or less.']], array_map(static fn (array $violation): array => [$violation['propertyPath'], $violation['title']], self::recordsAt($problem, 'violations')));
    }

    public function testTheRefusalIsAProblemDocument(): void
    {
        $this->client->request('GET', '/api/organizations?limit=50');

        $this->assertResponseStatusCodeSame(422);
        $this->assertResponseHeaderSame('Content-Type', 'application/problem+json');
    }

    private function resolved(string $route): string
    {
        $organization = $this->anOrganization();

        return strtr($route, [self::ORGANIZATION => $organization, self::CONTACT => $this->aContactOf($organization)]);
    }

    private function anOrganization(): string
    {
        return self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']]), 'id');
    }

    private function aContactOf(string $organization): string
    {
        return self::stringAt($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Ada', 'lastName' => 'Lovelace'], 'organizationIds' => [$organization]]), 'id');
    }
}
