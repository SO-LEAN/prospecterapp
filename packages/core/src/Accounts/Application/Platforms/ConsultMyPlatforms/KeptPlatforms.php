<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Platforms\ConsultMyPlatforms;

use Prospecter\Core\Accounts\Application\Platforms\MyPlatforms;

/**
 * Keeps the answer unchanged for a client that reads it instead of displaying it (ADR 0085).
 */
final class KeptPlatforms implements ConsultMyPlatformsOutput
{
    public private(set) MyPlatforms $platforms;

    public function present(MyPlatforms $platforms): void
    {
        $this->platforms = $platforms;
    }
}
