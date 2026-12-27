<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class UnknownStage extends BusinessRuleViolation
{
    public static function named(string $name): self
    {
        return self::because('An opportunity moves to a stage of the pipeline', 'stage', context: ['stage' => $name]);
    }
}
