<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp;

use Prospecter\Core\Prospecting\Application\Organization\AccountFollowUps;

/**
 * Keeps the answer as it is, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptWhoToFollowUp implements ViewWhoToFollowUpOutput
{
    public private(set) AccountFollowUps $followUps;

    public function present(AccountFollowUps $followUps): void
    {
        $this->followUps = $followUps;
    }
}
