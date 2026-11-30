<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

/**
 * A command a policy returns for an event. A policy that changes several aggregates returns one command per
 * aggregate, keyed by the aggregate's identity: the worker then runs each one in its own transaction, with its own
 * inbox item (ADR 0243). A policy's single command concerns the event as a whole, and names no aggregate.
 */
final readonly class CommandToSend
{
    public function __construct(public object $command, public ?string $aggregateId = null)
    {
    }

    /**
     * The key of its inbox item: the event's id, followed by the aggregate's when it names one.
     */
    public function inboxKeyFor(TransportedEvent $event): string
    {
        return null === $this->aggregateId ? $event->eventId : $event->eventId.'#'.$this->aggregateId;
    }
}
