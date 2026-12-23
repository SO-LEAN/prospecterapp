<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Handler;

/**
 * A policy depends on nothing but its context's read model ports (ADR 0203, 0243).
 *
 * @method object|array<string, object>|null __invoke(object $event) narrowed by each policy to its events and its commands
 */
interface Policy
{
}
