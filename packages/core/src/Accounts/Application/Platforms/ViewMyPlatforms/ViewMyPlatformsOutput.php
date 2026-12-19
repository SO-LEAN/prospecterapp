<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Platforms\ViewMyPlatforms;

use Prospecter\Core\Accounts\Application\Platforms\MyPlatforms;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewMyPlatformsOutput extends OutputPort
{
    public function present(MyPlatforms $platforms): void;
}
