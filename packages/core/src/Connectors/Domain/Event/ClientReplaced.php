<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

/**
 * An administrator replaced their account's client at a provider with another client, or gave it a new secret.
 */
final readonly class ClientReplaced extends ClientEvent
{
}
