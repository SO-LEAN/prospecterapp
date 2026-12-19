<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewWhoToFollowUpOutput extends OutputPort
{
    public function present(WhoToFollowUp $toFollowUp): void;
}
