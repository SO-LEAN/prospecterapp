<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\PlatformResource;
use App\Me\Resource\PlatformsLinksResource;
use App\Me\Resource\PlatformsResource;
use App\Shared\Links;
use Prospecter\Core\Accounts\Application\Platforms\ConsultMyPlatforms\ConsultMyPlatformsOutput;
use Prospecter\Core\Accounts\Application\Platforms\MyPlatform;
use Prospecter\Core\Accounts\Application\Platforms\MyPlatforms;

/**
 * Presents my prospecting platforms as the API shows them. Each call builds its own presenter (ADR 0085).
 */
final class PlatformsResourcePresenter implements ConsultMyPlatformsOutput
{
    public private(set) PlatformsResource $resource;

    public function __construct(private readonly Links $links)
    {
    }

    public function present(MyPlatforms $platforms): void
    {
        $this->resource = new PlatformsResource(
            array_map(static fn (MyPlatform $platform): PlatformResource => new PlatformResource($platform->address, $platform->host), $platforms->platforms),
            new PlatformsLinksResource($this->links->to('api_me_platforms'), $this->links->to('api_me_change_platforms')),
        );
    }
}
