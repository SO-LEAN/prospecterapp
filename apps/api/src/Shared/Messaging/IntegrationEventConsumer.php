<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use App\Shared\Persistence\ConditionFailed;
use App\Shared\Persistence\DynamoUnitOfWork;
use Bref\Context\Context;
use Bref\Event\Handler;
use Monolog\Attribute\WithMonologChannel;
use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\ClockInterface;

/**
 * The worker. The subscriptions' rules invoke this function with an event. It asks the subscription's reaction for
 * its commands: a policy may read the aggregates the event concerns, and return one command per aggregate (ADR 0243).
 * A read that fails writes nothing, and is thrown so that Lambda retries the whole event. Then the worker applies each
 * command once, in its own unit of work. That unit holds the command's inbox item, what the command writes and what
 * it publishes. The outbox carries the event the reaction reacted to as the cause, one level deeper.
 *
 * When a condition without a refusal, or another transaction on the same items, cancels a command's transaction, the
 * worker applies that command again from its reads. It retries three times at most, after a short random wait
 * (ADR 0104).
 *
 * The worker sorts the failures. It skips a command that its inbox kept. A failing command does not stop the others:
 * the worker runs them all, then fails with what failed. Another attempt would repeat some failures: a refusal
 * (translated by the command's decorators or detected at the commit), an unreadable event, an unknown subscription, a
 * loop. The worker sends those to the failures queue, without a retry. Several failures go there too when each one is
 * such a failure. The worker throws any other failure, so that Lambda retries it and then gives up into the same
 * queue. An attempt again skips the commands already applied. In doubt, the worker retries a failure.
 */
#[WithMonologChannel('messaging')]
final readonly class IntegrationEventConsumer implements Handler
{
    private const int RETRIES_OF_A_CONFLICT = 3;
    private const int LONGEST_WAIT_BEFORE_A_RETRY_IN_MS = 100;

    public function __construct(
        private Subscriptions $subscriptions,
        private EventCodec $codec,
        private Causation $causation,
        private DynamoUnitOfWork $unitOfWork,
        private Inbox $inbox,
        private IntegrationFailures $failures,
        private LoggerInterface $logger,
        private ClockInterface $clock,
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
            $this->applyAgainOnAConflict($subscription, $event, $reaction, $command);
        } catch (AlreadyApplied $delivered) {
            $this->logger->info('Event delivered again, applied once: {message}', ['message' => $delivered->getMessage(), 'subscription' => $subscription->name, 'eventId' => $event->eventId, 'correlationId' => $event->correlationId]);
        }
    }

    private function applyAgainOnAConflict(Subscription $subscription, TransportedEvent $event, Reaction $reaction, CommandToSend $command): void
    {
        for ($retry = 1;; ++$retry) {
            try {
                $this->applyInItsUnit($subscription, $event, $reaction, $command);

                return;
            } catch (ConditionFailed $conflict) {
                if ($retry > self::RETRIES_OF_A_CONFLICT) {
                    throw $conflict;
                }

                $this->clock->sleep(random_int(1, self::LONGEST_WAIT_BEFORE_A_RETRY_IN_MS) / 1000);
            }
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
