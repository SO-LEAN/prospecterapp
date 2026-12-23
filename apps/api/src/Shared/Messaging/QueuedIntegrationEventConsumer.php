<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use Bref\Context\Context;
use Bref\Event\Handler;
use Bref\Event\Sqs\SqsEvent;
use Bref\Event\Sqs\SqsRecord;

/**
 * MiniStack refuses an invocation beyond the worker's reserved concurrency, and a rule does not retry it. So
 * locally, the rules put the invocations in a queue (ADR 0131). At the last receive, the invocation goes to the
 * failures, the way Lambda keeps what it gives up after its two retries.
 */
final readonly class QueuedIntegrationEventConsumer implements Handler
{
    /** the first attempt and Lambda's two retries */
    private const int RECEIVES_OF_AN_INVOCATION = 3;

    public function __construct(private IntegrationEventConsumer $worker, private IntegrationFailures $failures)
    {
    }

    public function handle(mixed $event, Context $context): null
    {
        if (!self::isQueued($event)) {
            return $this->worker->handle($event, $context);
        }

        foreach (new SqsEvent($event)->getRecords() as $record) {
            $this->apply($record, $context);
        }

        return null;
    }

    /**
     * @throws \Throwable the failure that the queue delivers again
     */
    private function apply(SqsRecord $record, Context $context): void
    {
        $invocation = json_decode($record->getBody(), true);

        try {
            $this->worker->handle($invocation, $context);
        } catch (\Throwable $failure) {
            if ($record->getApproximateReceiveCount() < self::RECEIVES_OF_AN_INVOCATION) {
                throw $failure;
            }

            $this->failures->keep($invocation, $failure, $context, IntegrationFailures::RETRIES_EXHAUSTED);
        }
    }

    private static function isQueued(mixed $event): bool
    {
        return is_array($event) && array_key_exists('Records', $event);
    }
}
