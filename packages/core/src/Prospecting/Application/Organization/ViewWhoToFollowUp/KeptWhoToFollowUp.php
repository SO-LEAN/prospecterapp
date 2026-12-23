<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp;

use Prospecter\Core\Prospecting\Application\Organization\AccountFollowUps;

final class KeptWhoToFollowUp implements ViewWhoToFollowUpOutput
{
    public private(set) AccountFollowUps $followUps;

    public function present(AccountFollowUps $followUps): void
    {
        $this->followUps = $followUps;
    }
}
