<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

/**
 * A policy that changes several aggregates returns one command per aggregate, so that the worker runs each
 * in its own transaction (ADR 0243).
 */
final readonly class CommandToSend
{
    public function __construct(public object $command, public ?string $aggregateId = null)
    {
    }

    public function inboxKeyFor(TransportedEvent $event): string
    {
        return null === $this->aggregateId ? $event->eventId : $event->eventId.'#'.$this->aggregateId;
    }
}
