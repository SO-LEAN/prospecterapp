<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;

/**
 * An organization Prospecting prospects, which an opportunity deals with or names as its end client (ADR 0197).
 */
final readonly class OrganizationId extends Uuid
{
}
