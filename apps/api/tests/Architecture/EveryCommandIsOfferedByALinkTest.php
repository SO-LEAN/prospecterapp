<?php

declare(strict_types=1);

namespace Tests\App\Architecture;

use App\Shared\Resource\Offers;
use App\Shared\Typed;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Tests\App\Base\SendsACommand;

/**
 * A resource links every command it offers, so that the SPA and an AI send it through that link (ADR 0224). A command
 * is a route whose controller sends one through the command bus. A links resource offers it when one of its
 * properties names the route with `#[Offers]`.
 */
class EveryCommandIsOfferedByALinkTest extends KernelTestCase
{
    /**
     * Sent without a resource to read their link from: Booking's public routes, which anyone with a booking link
     * reaches without signing in; Gmail's push to the account; and the code that Google sends back after `connectGoogle`
     * or `reconnect`.
     */
    private const array WITHOUT_LINK = [
        'api_public_booking_book',
        'api_gmail_notifications',
        'api_me_connections_google_connect',
        'api_sign_up',
        'api_sign_up_confirm',
    ];

    public function testEveryCommandIsOfferedByALink(): void
    {
        $withoutLink = array_diff(array_keys($this->commands()), $this->offered(), self::WITHOUT_LINK);

        $this->assertSame([], array_values(array_map($this->named(...), $withoutLink)), 'Commands that no #[Offers] declares');
    }

    public function testEveryCommandSentWithoutALinkExists(): void
    {
        $routes = self::routes();

        $this->assertSame([], array_values(array_filter(self::WITHOUT_LINK, static fn (string $route): bool => null === $routes->get($route))), 'Routes in WITHOUT_LINK that no longer exist');
    }

    /**
     * @return array<string, Route> by name
     */
    private function commands(): array
    {
        return array_filter(self::routes()->all(), static fn (Route $route): bool => SendsACommand::controller($route->getDefault('_controller')));
    }

    /**
     * @return list<string> the routes that a property of a links resource offers
     */
    private function offered(): array
    {
        $offered = [];
        foreach ($this->linksResources() as $resource) {
            foreach ($resource->getProperties() as $property) {
                foreach ($property->getAttributes(Offers::class) as $offers) {
                    $offered = [...$offered, ...$offers->newInstance()->routes];
                }
            }
        }

        return $offered;
    }

    /**
     * @return list<\ReflectionClass<object>>
     */
    private function linksResources(): array
    {
        $resources = [];
        $source = (self::$kernel ?? self::bootKernel())->getProjectDir().'/src/';
        foreach (glob($source.'*/Resource/*.php') ?: [] as $file) {
            $name = 'App\\'.str_replace(['/', '.php'], ['\\', ''], substr($file, strlen($source)));
            if (class_exists($name)) {
                $resources[] = new \ReflectionClass($name);
            }
        }

        return $resources;
    }

    private static function routes(): RouteCollection
    {
        return Typed::object(self::getContainer()->get(RouterInterface::class), RouterInterface::class)->getRouteCollection();
    }

    private function named(string $routeName): string
    {
        $route = self::routes()->get($routeName);

        return sprintf('%s %s (%s)', implode('|', $route?->getMethods() ?? []), $route?->getPath(), $routeName);
    }
}
