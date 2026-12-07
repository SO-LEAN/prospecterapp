<?php

declare(strict_types=1);

namespace Tests\App\Architecture;

use App\Shared\Typed;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouterInterface;

/**
 * The API's controllers, read from its routes.
 */
trait ListsTheApiControllers
{
    /**
     * @return list<class-string>
     */
    private function controllers(): array
    {
        return array_values(array_unique(array_filter(array_map(self::controllerOf(...), $this->routes()))));
    }

    /**
     * @return list<Route>
     */
    private function routes(): array
    {
        return array_values(Typed::object(self::getContainer()->get(RouterInterface::class), RouterInterface::class)->getRouteCollection()->all());
    }

    /**
     * @return class-string|null
     */
    private static function controllerOf(Route $route): ?string
    {
        $controller = explode('::', Typed::string($route->getDefault('_controller')))[0];

        return str_starts_with($controller, 'App\\') && class_exists($controller) ? $controller : null;
    }
}
