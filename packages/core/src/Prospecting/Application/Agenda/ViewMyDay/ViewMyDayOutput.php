<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewMyDay;

use Prospecter\Core\Prospecting\Application\Agenda\MyDay;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewMyDayOutput extends OutputPort
{
    public function present(MyDay $myDay): void;
}
