<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * A translator's refusal or failure comes back as it was thrown, so that the command that published the event
 * refuses or fails with it (ADR 0097, 0203).
 */
final readonly class RoutingEvents implements Events
{
    public function __construct(
        #[Target]
        private MessageBusInterface $eventBus,
        private Delivery $delivery,
        private EventCodec $codec,
        private Causation $causation,
    ) {
    }

    public function publish(object ...$events): void
    {
        foreach ($events as $event) {
            $this->route($event);
        }
    }

    private function route(object $event): void
    {
        $transported = $this->codec->encode($event, $this->causation->current());

        if ($event instanceof DomainEvent) {
            $this->causation->within($transported->causeOfATranslation(), fn () => $this->translate($event));
        }

        $this->delivery->deliver($transported);
    }

    private function translate(DomainEvent $event): void
    {
        try {
            $this->eventBus->dispatch($event);
        } catch (HandlerFailedException $failure) {
            throw $failure->getPrevious() ?? $failure;
        }
    }
}
