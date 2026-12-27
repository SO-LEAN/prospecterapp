<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ViewFigures;

final class KeptFigures implements ViewFiguresOutput
{
    public private(set) FiguresResponse $figures;

    public function present(FiguresResponse $figures): void
    {
        $this->figures = $figures;
    }
}
