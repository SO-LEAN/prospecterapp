<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp;

/**
 * Keeps the answer as it is, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptWhoToFollowUp implements ViewWhoToFollowUpOutput
{
    public private(set) WhoToFollowUp $toFollowUp;

    public function present(WhoToFollowUp $toFollowUp): void
    {
        $this->toFollowUp = $toFollowUp;
    }
}
