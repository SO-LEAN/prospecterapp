<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface CompareWithDirectoryOutput extends OutputPort
{
    public function present(DirectoryComparison $comparison): void;
}
