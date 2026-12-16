<?php

declare(strict_types=1);

namespace Tests\App\Shared;

use App\Shared\Typed;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Double\InMemoryLambda;
use Tests\App\Double\InMemorySqs;

/**
 * The redrive gives the worker again, asynchronously, the invocation each waiting failure keeps, whether Lambda gave it
 * up or the worker refused it, or the invocation a rule of the bus could not deliver, then forgets it. A message keeping
 * none, or keeping an event the worker cannot read, is left in the queue. What the worker keeps again during the redrive waits for the next one.
 */
class RedriveIntegrationFailuresCommandTest extends KernelTestCase
{
    private const string FAILURES = 'prospecter-test-integration-failures';
    private const int MOST_MESSAGES_OF_A_RECEIVE = 10;
    /** a redrive that reads the events it has just given back would never end */
    private const int MOST_INVOCATIONS_BEFORE_THE_TEST_GIVES_UP = 5;

    public function testTheEventsGivenUpByLambdaAndRefusedByTheWorkerAreGivenAgain(): void
    {
        $givenUp = $this->invocation('prospecting-erase-exchange');
        $refused = $this->invocation('prospecting-attach-collected-contact');
        $this->queue()->send(self::FAILURES, $this->failureOf($givenUp, 'RetriesExhausted'));
        $this->queue()->send(self::FAILURES, $this->failureOf($refused, 'Refused'));

        $this->assertSame(Command::SUCCESS, $this->redrive());

        $this->assertSame([
            ['function' => 'prospecter-test-worker', 'type' => 'Event', 'payload' => $givenUp],
            ['function' => 'prospecter-test-worker', 'type' => 'Event', 'payload' => $refused],
        ], $this->lambda()->invocations);
        $this->assertSame([], $this->queue()->messagesOf(self::FAILURES));
    }

    public function testTheInputThatARuleCouldNotDeliverIsGivenToTheWorker(): void
    {
        $this->queue()->send(self::FAILURES, $this->inputOfTheRule(), [
            'RULE_ARN' => 'arn:aws:events:eu-west-3:123456789012:rule/prospecter-test-integration/prospecting-track-follow-up',
            'TARGET_ARN' => 'arn:aws:lambda:eu-west-3:123456789012:function:prospecter-test-worker',
            'ERROR_CODE' => 'NO_PERMISSIONS',
            'ERROR_MESSAGE' => 'The rule may not invoke the worker',
        ]);

        $tester = $this->tester();
        $this->assertSame(Command::SUCCESS, $tester->execute([]));

        $this->assertSame([['function' => 'prospecter-test-worker', 'type' => 'Event', 'payload' => [
            'subscription' => 'prospecting-track-follow-up',
            'source' => 'prospecter.prospecting',
            'detailType' => 'ProspectingStopped.v1',
            'detail' => $this->detailOf('event-1'),
        ]]], $this->lambda()->invocations);
        $this->assertSame([], $this->queue()->messagesOf(self::FAILURES));
        $this->assertStringContainsString('The message message-of-receipt-1 (NO_PERMISSIONS: The rule may not invoke the worker): given to the worker again', $this->flattened($tester->getDisplay()));
    }

    public function testAnInputFromARuleThatNotedNoErrorIsGivenAgainWithAnUnknownReason(): void
    {
        $this->queue()->send(self::FAILURES, $this->inputOfTheRule(), [
            'RULE_ARN' => 'arn:aws:events:eu-west-3:123456789012:rule/prospecter-test-integration/prospecting-track-follow-up',
        ]);

        $tester = $this->tester();
        $this->assertSame(Command::SUCCESS, $tester->execute([]));

        $this->assertCount(1, $this->lambda()->invocations);
        $this->assertSame([], $this->queue()->messagesOf(self::FAILURES));
        $this->assertStringContainsString('The message message-of-receipt-1 (unknown: no message): given to the worker again', $this->flattened($tester->getDisplay()));
    }

    public function testTheEventsBeyondTheFirstReceiveAreGivenAgainToo(): void
    {
        $failures = array_map(fn (int $number): array => $this->invocation('subscription-'.$number), range(1, self::MOST_MESSAGES_OF_A_RECEIVE + 1));
        foreach ($failures as $refused) {
            $this->queue()->send(self::FAILURES, $this->failureOf($refused, 'Refused'));
        }

        $this->assertSame(Command::SUCCESS, $this->redrive());

        $this->assertSame($failures, array_column($this->lambda()->invocations, 'payload'));
        $this->assertSame([], $this->queue()->messagesOf(self::FAILURES));
    }

    public function testAnEventThatTheWorkerKeepsAgainIsGivenOnceByTheRedrive(): void
    {
        $refused = $this->invocation('prospecting-track-follow-up');
        $this->queue()->send(self::FAILURES, $this->failureOf($refused, 'Refused'));
        $this->lambda()->runEachPayloadThrough(function (array $payload): void {
            if (count($this->lambda()->invocations) < self::MOST_INVOCATIONS_BEFORE_THE_TEST_GIVES_UP) {
                $this->queue()->send(self::FAILURES, $this->failureOf($payload, 'Refused'));
            }
        });

        $this->assertSame(Command::SUCCESS, $this->redrive());

        $this->assertSame([['function' => 'prospecter-test-worker', 'type' => 'Event', 'payload' => $refused]], $this->lambda()->invocations);
        $this->assertSame([$refused], array_column($this->queue()->messagesOf(self::FAILURES), 'requestPayload'));
    }

    public function testAMessageKeepingNoInvocationIsLeftInTheQueue(): void
    {
        $this->queue()->send(self::FAILURES, '{"source": "prospecter.prospecting"}');

        $tester = $this->tester();
        $this->assertSame(Command::FAILURE, $tester->execute([]));

        $this->assertSame([], $this->lambda()->invocations);
        $this->assertCount(1, $this->queue()->messagesOf(self::FAILURES));
        $this->assertStringContainsString('The message message-of-receipt-1 keeps no invocation of the worker (unknown): left in the queue', $this->flattened($tester->getDisplay()));
        $this->assertStringContainsString('Gave the worker again 0 events of the failures.', $this->flattened($tester->getDisplay()));
    }

    public function testAnEventThatTheWorkerCannotReadIsLeftInTheQueue(): void
    {
        $withoutItsType = ['detailType' => null] + $this->invocation('prospecting-track-follow-up');
        $this->queue()->send(self::FAILURES, $this->failureOf($withoutItsType, 'Refused'));

        $tester = $this->tester();
        $this->assertSame(Command::FAILURE, $tester->execute([]));

        $this->assertSame([], $this->lambda()->invocations);
        $this->assertSame([$withoutItsType], array_column($this->queue()->messagesOf(self::FAILURES), 'requestPayload'));
        $this->assertStringContainsString('The message message-of-receipt-1 keeps an event the worker cannot read (The event cannot be read: Expected a string, got null.): left in the queue', $this->flattened($tester->getDisplay()));
        $this->assertStringContainsString('Gave the worker again 0 events of the failures.', $this->flattened($tester->getDisplay()));
    }

    private function redrive(): int
    {
        return $this->tester()->execute([]);
    }

    private function tester(): CommandTester
    {
        return new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:integration:redrive'));
    }

    private function flattened(string $display): string
    {
        return trim((string) preg_replace('/[\s!\[\]]+/', ' ', $display));
    }

    /**
     * What the rule's input transformer made of the event: the worker's invocation, which the rule could not deliver.
     */
    private function inputOfTheRule(): string
    {
        return json_encode([
            'subscription' => 'prospecting-track-follow-up',
            'source' => 'prospecter.prospecting',
            'detailType' => 'ProspectingStopped.v1',
            'detail' => $this->detailOf('event-1'),
        ], \JSON_THROW_ON_ERROR);
    }

    private function queue(): InMemorySqs
    {
        return Typed::object(self::getContainer()->get(InMemorySqs::class), InMemorySqs::class);
    }

    private function lambda(): InMemoryLambda
    {
        return Typed::object(self::getContainer()->get(InMemoryLambda::class), InMemoryLambda::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function invocation(string $subscription): array
    {
        return ['subscription' => $subscription, 'source' => 'prospecter.prospecting.internal', 'detailType' => 'ProspectingStopped.v1', 'detail' => $this->detailOf($subscription)];
    }

    /**
     * @return array<string, mixed> an event's detail, as the worker reads it
     */
    private function detailOf(string $eventId): array
    {
        return ['eventId' => $eventId, 'occurredAt' => '2026-12-11T09:00:00+00:00', 'correlationId' => 'correlation-1', 'causationId' => null, 'depth' => 0, 'payload' => ['organizationId' => 'organization-1']];
    }

    /**
     * @param array<string, mixed> $invocation
     */
    private function failureOf(array $invocation, string $condition): string
    {
        return json_encode([
            'version' => '1.0',
            'requestContext' => ['condition' => $condition],
            'requestPayload' => $invocation,
            'responsePayload' => ['errorType' => 'RuntimeException', 'errorMessage' => 'failed'],
        ], \JSON_THROW_ON_ERROR);
    }
}
