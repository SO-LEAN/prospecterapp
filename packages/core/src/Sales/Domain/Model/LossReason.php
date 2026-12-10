<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

use Prospecter\Core\Sales\Domain\Exception\LossWithoutReason;

/**
 * Why an opportunity was lost.
 */
enum LossReason: string
{
    case Price = 'price';
    case Timing = 'timing';
    case AnotherCandidateChosen = 'anotherCandidateChosen';
    case ProjectAbandoned = 'projectAbandoned';
    case Other = 'other';

    /**
     * @throws LossWithoutReason
     */
    public static function named(?string $name): self
    {
        return self::tryFrom($name ?? '') ?? throw LossWithoutReason::refused();
    }
}
