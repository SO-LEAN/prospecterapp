<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ViewMyTeam;

use Prospecter\Core\Accounts\Application\Member\MyTeam;

/**
 * Keeps the answer unchanged for a client that reads it instead of displaying it (ADR 0085).
 */
final class KeptTeam implements ViewMyTeamOutput
{
    public private(set) MyTeam $team;

    public function present(MyTeam $team): void
    {
        $this->team = $team;
    }
}
