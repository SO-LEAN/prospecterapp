<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ViewMyTeam;

use Prospecter\Core\Accounts\Application\Member\MyTeam;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewMyTeamOutput extends OutputPort
{
    public function present(MyTeam $team): void;
}
