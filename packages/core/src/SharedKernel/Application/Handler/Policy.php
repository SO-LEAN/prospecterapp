<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Handler;

/**
 * When an event happens, and when a condition on its data holds, a command runs (event storming, ADR 0200, 0203). A
 * policy only turns the event into that command, filled: the delivery sends the command through the command handlers'
 * decorators. Its signature names the events it listens to, by a union type when there are several. A condition that
 * needs a state or personal data belongs to the command's use case.
 *
 * When the event concerns several aggregates, the policy reads them through a read model port of its context and
 * returns one command per aggregate, keyed by the aggregate's identity: each command runs in its own unit (ADR 0243).
 * It depends on nothing else.
 *
 * @method object|array<string, object>|null __invoke(object $event) narrowed by each policy to its events and its commands
 */
interface Policy
{
}
