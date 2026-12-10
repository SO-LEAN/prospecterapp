<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold;

/**
 * Keeps the answer as it is, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptHolders implements WhichContactsOthersHoldOutput
{
    /**
     * @var array<string, string>
     */
    public private(set) array $holders = [];

    public function present(array $holders): void
    {
        $this->holders = $holders;
    }
}
