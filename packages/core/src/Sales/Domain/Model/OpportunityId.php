<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;

/**
 * An opportunity's id. The client that opens the opportunity gives it.
 */
final readonly class OpportunityId extends Uuid
{
}
