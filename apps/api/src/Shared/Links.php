<?php

declare(strict_types=1);

namespace App\Shared;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\TemplatedLinkResource;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouterInterface;

/**
 * Builds a route's link, with the method the route accepts. A route whose values are known gets a plain link. Otherwise
 * the link is a URI template (RFC 6570) of the route's path, and of its query when it takes one, that the client fills.
 */
final readonly class Links
{
    public function __construct(private RouterInterface $router)
    {
    }

    /**
     * @param array<string, string> $parameters
     */
    public function to(string $routeName, array $parameters = []): LinkResource
    {
        $route = $this->route($routeName);

        return new LinkResource($this->router->generate($routeName, $parameters, UrlGeneratorInterface::ABSOLUTE_PATH), self::methodOf($route));
    }

    public function templated(string $routeName, string ...$queryVariables): TemplatedLinkResource
    {
        $route = $this->route($routeName);

        return new TemplatedLinkResource($route->getPath().self::queryTemplateOf($queryVariables), self::methodOf($route), templated: true);
    }

    /**
     * The form-style query expansion of RFC 6570, `{?from,to}`, or nothing for a route that takes no query.
     *
     * @param array<string> $variables
     */
    private static function queryTemplateOf(array $variables): string
    {
        return [] === $variables ? '' : '{?'.implode(',', $variables).'}';
    }

    private function route(string $routeName): Route
    {
        return $this->router->getRouteCollection()->get($routeName) ?? throw new \LogicException(sprintf('No route "%s"', $routeName));
    }

    private static function methodOf(Route $route): string
    {
        return $route->getMethods()[0] ?? 'GET';
    }
}
