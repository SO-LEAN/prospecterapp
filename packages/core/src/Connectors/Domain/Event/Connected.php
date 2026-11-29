<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

/**
 * A member connected their account at a provider for the first time, or after they disconnected it.
 */
final readonly class Connected extends ConnectionEvent
{
}
