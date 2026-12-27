<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use App\Shared\Persistence\DynamoUnitOfWork;
use Bref\Context\Context;
use Bref\Event\Handler;
use Monolog\Attribute\WithMonologChannel;
use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessException;
use Psr\Log\LoggerInterface;

/**
 * In doubt, the worker retries a failure. Only a failure that another attempt would repeat goes to the
 * failures queue without a retry (ADR 0101, 0104, 0243).
 */
#[WithMonologChannel('messaging')]
final readonly class IntegrationEventConsumer implements Handler
{
    public function __construct(
        private Subscriptions $subscriptions,
        private EventCodec $codec,
        private Causation $causation,
        private DynamoUnitOfWork $unitOfWork,
        private Inbox $inbox,
        private IntegrationFailures $failures,
        private LoggerInterface $logger,
        private ConflictRetries $conflictRetries,
    ) {
    }

    public function handle(mixed $event, Context $context): null
    {
        try {
            $this->apply(Invocation::of($event));
        } catch (\Throwable $failure) {
            $this->fail($failure, $event, $context);
        }

        return null;
    }

    private function apply(Invocation $invocation): void
    {
        $subscription = $this->subscriptions->named($invocation->subscription);
        EventLoop::ensureNotReachedBy($invocation->event);
        $reaction = $this->subscriptions->reactionOf($subscription, $invocation->event);
        $failures = [];

        foreach ($reaction->commandsFor($this->decode($invocation->event)) as $command) {
            try {
                $this->applyOnce($subscription, $invocation->event, $reaction, $command);
            } catch (\Throwable $failure) {
                $failures[] = $failure;
            }
        }

        if ([] !== $failures) {
            throw ReactionsFailed::of($failures);
        }
    }

    private function applyOnce(Subscription $subscription, TransportedEvent $event, Reaction $reaction, CommandToSend $command): void
    {
        try {
            $this->conflictRetries->apply(fn () => $this->applyInItsUnit($subscription, $event, $reaction, $command));
        } catch (AlreadyApplied $delivered) {
            $this->logger->info('Event delivered again, applied once: {message}', ['message' => $delivered->getMessage(), 'subscription' => $subscription->name, 'eventId' => $event->eventId, 'correlationId' => $event->correlationId]);
        }
    }

    private function applyInItsUnit(Subscription $subscription, TransportedEvent $event, Reaction $reaction, CommandToSend $command): void
    {
        $this->unitOfWork->begin();

        try {
            $this->react($subscription, $event, $reaction, $command);
            $this->unitOfWork->commit();
        } finally {
            $this->unitOfWork->discard();
        }
    }

    private function react(Subscription $subscription, TransportedEvent $event, Reaction $reaction, CommandToSend $command): void
    {
        if ($subscription->inbox) {
            $this->inbox->receive($subscription, $event, $command);
        }

        $this->causation->within($event->causeOfAReaction(), static fn () => $reaction->send($command));
    }

    /**
     * @throws UnreadableEvent
     */
    private function decode(TransportedEvent $event): object
    {
        try {
            return $this->codec->decode($event);
        } catch (\Throwable $failure) {
            throw UnreadableEvent::because($failure);
        }
    }

    /**
     * @throws \Throwable a failure that another attempt may not repeat, so that Lambda retries it
     */
    private function fail(\Throwable $failure, mixed $invocation, Context $context): void
    {
        $this->logger->error('Event not applied: {message}', ['message' => $failure->getMessage(), 'exception' => $failure] + Invocation::traceOf($invocation) + self::reasonOf($failure));

        if (!self::isRepeatedByAnotherAttempt($failure)) {
            throw $failure;
        }

        $this->failures->keep($invocation, $failure, $context);
    }

    private static function isRepeatedByAnotherAttempt(\Throwable $failure): bool
    {
        return $failure instanceof ReactionsFailed && array_all($failure->failures, self::isRepeatedByAnotherAttempt(...))
            || $failure instanceof UseCaseRefused
            || $failure instanceof BusinessException
            || $failure instanceof UnreadableEvent
            || $failure instanceof UnknownSubscription
            || $failure instanceof EventLoop;
    }

    /**
     * @return array{reason?: string, field?: string}
     */
    private static function reasonOf(\Throwable $failure): array
    {
        return $failure instanceof UseCaseRefused ? ['reason' => $failure->reason, 'field' => $failure->field] : [];
    }
}
