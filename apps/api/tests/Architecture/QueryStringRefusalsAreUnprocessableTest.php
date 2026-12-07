<?php

declare(strict_types=1);

namespace Tests\App\Architecture;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;

/**
 * A refused query string answers 422, like the API's other refusals. Symfony's default for `#[MapQueryString]` is 404,
 * which tells the client that the resource does not exist.
 */
final class QueryStringRefusalsAreUnprocessableTest extends KernelTestCase
{
    use ListsTheApiControllers;

    public function testEveryQueryStringTheApiMapsIsRefusedWithA422(): void
    {
        $queryStrings = $this->queryStrings();

        $this->assertNotEmpty($queryStrings);
        $this->assertSame([], array_keys(array_filter($queryStrings, static fn (MapQueryString $queryString): bool => Response::HTTP_UNPROCESSABLE_ENTITY !== $queryString->validationFailedStatusCode)), 'Query strings refused with a status other than 422');
    }

    /**
     * @return array<string, MapQueryString> by controller and parameter
     */
    private function queryStrings(): array
    {
        $queryStrings = [];
        foreach ($this->controllers() as $controller) {
            foreach (new \ReflectionMethod($controller, '__invoke')->getParameters() as $parameter) {
                foreach ($parameter->getAttributes(MapQueryString::class) as $attribute) {
                    $queryStrings[$controller.'::$'.$parameter->getName()] = $attribute->newInstance();
                }
            }
        }

        return $queryStrings;
    }
}
