<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Platforms;

/**
 * The prospecting platforms I open from the application, in my order.
 */
final readonly class MyPlatforms
{
    /**
     * @param list<MyPlatform> $platforms
     */
    public function __construct(
        public array $platforms,
    ) {
    }
}
