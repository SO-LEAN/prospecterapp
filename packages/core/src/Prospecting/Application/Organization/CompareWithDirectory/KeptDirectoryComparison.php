<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory;

final class KeptDirectoryComparison implements CompareWithDirectoryOutput
{
    public private(set) DirectoryComparison $comparison;

    public function present(DirectoryComparison $comparison): void
    {
        $this->comparison = $comparison;
    }
}
