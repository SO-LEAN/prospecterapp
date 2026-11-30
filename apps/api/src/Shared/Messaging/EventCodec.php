<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use App\Shared\Identities;
use App\Shared\Typed;

/**
 * Encodes an event for transport, and decodes it back. Domain events and integration events work alike: only their
 * lists differ. Their sources tell them apart when they have the same name.
 */
final readonly class EventCodec
{
    public function __construct(
        private DomainEventTypes $domainEvents,
        private IntegrationEventTypes $integrationEvents,
        private Payloads $payloads,
        private Identities $identities,
    ) {
    }

    public function encode(object $event, Cause $cause): TransportedEvent
    {
        [$source, $detailType] = $this->domainEvents->typeOf($event::class)
            ?? $this->integrationEvents->typeOf($event::class)
            ?? throw new \LogicException(sprintf('%s is listed neither in DomainEventTypes nor in IntegrationEventTypes', $event::class));
        $payload = $this->payloads->of($event);

        return new TransportedEvent($source, $detailType, $this->identities->next(), Typed::string($payload['occurredAt']), $cause->correlationId, $cause->causationId, $cause->depth, $payload);
    }

    public function decode(TransportedEvent $event): object
    {
        $types = $this->typesOf($event);
        $class = $types->classOf($event->source, $event->detailType)
            ?? throw new \LogicException(sprintf('No event %s from %s is known', $event->detailType, $event->source));

        return $this->payloads->event($class, $types->currentFieldsOf($event->source, $event->detailType, $event->payload));
    }

    private function typesOf(TransportedEvent $event): EventTypes
    {
        return null === $this->domainEvents->classOf($event->source, $event->detailType) ? $this->integrationEvents : $this->domainEvents;
    }
}
