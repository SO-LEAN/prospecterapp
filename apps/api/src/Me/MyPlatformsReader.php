<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\PlatformsResource;
use App\Shared\Links;
use Prospecter\Core\Accounts\Application\Platforms\ViewMyPlatforms\ViewMyPlatforms;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads my prospecting platforms as the API shows them. A command returns nothing, so a controller calls this reader
 * after a command to answer with the fresh resource.
 */
final readonly class MyPlatformsReader
{
    public function __construct(
        #[Target]
        private QueryHandler $viewMyPlatforms,
        private Links $links,
    ) {
    }

    public function read(string $me): PlatformsResource
    {
        $presenter = new PlatformsResourcePresenter($this->links);
        $this->viewMyPlatforms->__invoke(new ViewMyPlatforms($me), $presenter);

        return $presenter->resource;
    }
}
