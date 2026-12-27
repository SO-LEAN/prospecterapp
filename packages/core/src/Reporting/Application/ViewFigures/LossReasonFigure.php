<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ViewFigures;

final readonly class LossReasonFigure
{
    public function __construct(
        public string $reason,
        public int $opportunities,
    ) {
    }
}
