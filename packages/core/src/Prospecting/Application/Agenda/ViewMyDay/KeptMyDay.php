<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewMyDay;

use Prospecter\Core\Prospecting\Application\Agenda\MyDay;

final class KeptMyDay implements ViewMyDayOutput
{
    public private(set) MyDay $myDay;

    public function present(MyDay $myDay): void
    {
        $this->myDay = $myDay;
    }
}
