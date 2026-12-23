<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Handler;

/**
 * A published query's output port extends nothing, since a Contract imports nothing (ADR 0047, 0085).
 */
interface OutputPort
{
}
