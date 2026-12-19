<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ViewFigures;

/**
 * Keeps the response unchanged, for a client that reads it instead of displaying it (ADR 0085).
 */
final class KeptFigures implements ViewFiguresOutput
{
    public private(set) FiguresResponse $figures;

    public function present(FiguresResponse $figures): void
    {
        $this->figures = $figures;
    }
}
