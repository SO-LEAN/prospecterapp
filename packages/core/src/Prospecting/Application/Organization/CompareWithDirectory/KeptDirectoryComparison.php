<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory;

/**
 * Keeps the answer as it is, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptDirectoryComparison implements CompareWithDirectoryOutput
{
    public private(set) DirectoryComparison $comparison;

    public function present(DirectoryComparison $comparison): void
    {
        $this->comparison = $comparison;
    }
}
