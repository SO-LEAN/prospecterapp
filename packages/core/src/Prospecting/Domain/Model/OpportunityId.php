<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;

/**
 * An opportunity that Sales keeps, by its identity only.
 */
final readonly class OpportunityId extends Uuid
{
}
