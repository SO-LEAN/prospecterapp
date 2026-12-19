<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ViewFigures;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewFiguresOutput extends OutputPort
{
    public function present(FiguresResponse $figures): void;
}
