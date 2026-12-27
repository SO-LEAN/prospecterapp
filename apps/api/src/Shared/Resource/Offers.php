<?php

declare(strict_types=1);

namespace App\Shared\Resource;

/**
 * `docs/architecture/api.md`, "Links".
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final readonly class Offers
{
    /** @var list<string> */
    public array $routes;

    public function __construct(string ...$routes)
    {
        $this->routes = array_values($routes);
    }
}
