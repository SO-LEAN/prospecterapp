<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Platforms\ViewMyPlatforms;

use Prospecter\Core\Accounts\Application\Platforms\MyPlatforms;

final class KeptPlatforms implements ViewMyPlatformsOutput
{
    public private(set) MyPlatforms $platforms;

    public function present(MyPlatforms $platforms): void
    {
        $this->platforms = $platforms;
    }
}
