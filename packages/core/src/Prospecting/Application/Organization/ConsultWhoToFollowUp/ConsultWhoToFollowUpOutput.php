<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ConsultWhoToFollowUp;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultWhoToFollowUpOutput extends OutputPort
{
    public function present(WhoToFollowUp $toFollowUp): void;
}
