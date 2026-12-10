<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;

/**
 * An exchange of Prospecting, from which an opportunity was opened (ADR 0197).
 */
final readonly class ExchangeId extends Uuid
{
}
