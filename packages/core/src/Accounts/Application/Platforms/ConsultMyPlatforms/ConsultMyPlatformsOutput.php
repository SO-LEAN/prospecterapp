<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Platforms\ConsultMyPlatforms;

use Prospecter\Core\Accounts\Application\Platforms\MyPlatforms;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultMyPlatformsOutput extends OutputPort
{
    public function present(MyPlatforms $platforms): void;
}
