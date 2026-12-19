<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewColleaguesToTransferTo;

/**
 * Keeps the answer unchanged, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptColleaguesToTransferTo implements ViewColleaguesToTransferToOutput
{
    /** @var list<string> */
    public private(set) array $memberIds;

    public function present(array $memberIds): void
    {
        $this->memberIds = $memberIds;
    }
}
