<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use App\Shared\Persistence\DynamoUnitOfWork;
use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Psr\Log\LoggerInterface;

/**
 * Delivers an event once the command that published it is written, as the worker does after the commit (ADR 0101,
 * ADR 0243). The event goes through JSON as if it travelled. Then it is decoded for each reaction that listens to it,
 * internal ones included. Each command of a reaction runs in its own unit of work, applied again on a conflict. A
 * reaction's failure, a refusal included, is logged: it leaves the command written, and the reaction's other commands
 * still run. There is no inbox: a reaction runs once. Only the API's tests deliver this way.
 */
final readonly class SynchronousDelivery implements Delivery
{
    public function __construct(
        private Subscriptions $subscriptions,
        private EventCodec $codec,
        private Causation $causation,
        private DynamoUnitOfWork $unitOfWork,
        private ConflictRetries $conflictRetries,
        private LoggerInterface $logger,
    ) {
    }

    public function deliver(TransportedEvent $event): void
    {
        EventLoop::ensureNotReachedBy($event);

        $received = $this->carried($event);

        $this->unitOfWork->afterTheCommit(fn () => $this->reactTo($received));
    }

    private function reactTo(TransportedEvent $event): void
    {
        foreach ($this->subscriptions->reactingTo($event) as $reaction) {
            $this->causation->within($event->causeOfAReaction(), fn () => $this->loggingItsFailure($event, fn () => $this->react($reaction, $event)));
        }
    }

    private function react(Reaction $reaction, TransportedEvent $event): void
    {
        foreach ($reaction->commandsFor($this->codec->decode($event)) as $command) {
            $this->loggingItsFailure($event, fn () => $this->conflictRetries->apply(static fn () => $reaction->send($command)));
        }
    }

    /**
     * @param \Closure(): void $work
     */
    private function loggingItsFailure(TransportedEvent $event, \Closure $work): void
    {
        try {
            $work();
        } catch (\Throwable $failure) {
            $this->logNotApplied($event, $failure);
        }
    }

    private function logNotApplied(TransportedEvent $event, \Throwable $failure): void
    {
        $reason = $failure instanceof UseCaseRefused ? ['reason' => $failure->reason, 'field' => $failure->field] : [];
        $this->logger->error('Event not applied: {message}', ['message' => $failure->getMessage(), 'exception' => $failure, 'detailType' => $event->detailType, 'eventId' => $event->eventId, 'correlationId' => $event->correlationId] + $reason);
    }

    private function carried(TransportedEvent $event): TransportedEvent
    {
        return TransportedEvent::fromEventBridge(json_decode(json_encode($event->toEventBridge(), \JSON_THROW_ON_ERROR), true, flags: \JSON_THROW_ON_ERROR));
    }
}
