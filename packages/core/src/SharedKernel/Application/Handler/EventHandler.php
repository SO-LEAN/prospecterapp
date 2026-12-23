<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Handler;

/**
 * A reaction to an event is a Policy, never an event handler (ADR 0203).
 *
 * @method void __invoke(object $event) narrowed by each handler to its event
 */
interface EventHandler
{
}
