<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ConsultFigures;

/**
 * How many of an account's opportunities were lost for a reason, by the reason's code.
 */
final readonly class LossReasonFigure
{
    public function __construct(
        public string $reason,
        public int $opportunities,
    ) {
    }
}
