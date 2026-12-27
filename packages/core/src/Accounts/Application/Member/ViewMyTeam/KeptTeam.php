<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ViewMyTeam;

use Prospecter\Core\Accounts\Application\Member\MyTeam;

final class KeptTeam implements ViewMyTeamOutput
{
    public private(set) MyTeam $team;

    public function present(MyTeam $team): void
    {
        $this->team = $team;
    }
}
