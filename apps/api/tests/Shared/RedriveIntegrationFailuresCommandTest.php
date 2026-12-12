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
 * The redrive gives the worker again, asynchronously, the invocation each failure keeps, whether Lambda gave it up
 * or the worker refused it, or the invocation a rule of the bus could not deliver, then forgets it; a message keeping
 * none is left in the queue.
 */
class RedriveIntegrationFailuresCommandTest extends KernelTestCase
{
    private const string FAILURES = 'prospecter-test-integration-failures';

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

    public function testAnEventThatARuleCouldNotDeliverIsGivenAsTheRuleWouldHaveGivenIt(): void
    {
        $this->queue()->send(self::FAILURES, $this->eventOfTheBus(), [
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
            'detail' => ['eventId' => 'event-1', 'payload' => ['organizationId' => 'organization-1']],
        ]]], $this->lambda()->invocations);
        $this->assertSame([], $this->queue()->messagesOf(self::FAILURES));
        $this->assertStringContainsString('The message message-of-receipt-1 (NO_PERMISSIONS: The rule may not invoke the worker): given to the worker again', $this->flattened($tester->getDisplay()));
    }

    public function testAnEventFromARuleThatNotedNoErrorIsGivenAgainWithAnUnknownReason(): void
    {
        $this->queue()->send(self::FAILURES, $this->eventOfTheBus(), [
            'RULE_ARN' => 'arn:aws:events:eu-west-3:123456789012:rule/prospecter-test-integration/prospecting-track-follow-up',
        ]);

        $tester = $this->tester();
        $this->assertSame(Command::SUCCESS, $tester->execute([]));

        $this->assertCount(1, $this->lambda()->invocations);
        $this->assertSame([], $this->queue()->messagesOf(self::FAILURES));
        $this->assertStringContainsString('The message message-of-receipt-1 (unknown: no message): given to the worker again', $this->flattened($tester->getDisplay()));
    }

    public function testAMessageKeepingNoInvocationIsLeftInTheQueue(): void
    {
        $this->queue()->send(self::FAILURES, '{"source": "prospecter.prospecting"}');

        $this->assertSame(Command::FAILURE, $this->redrive());

        $this->assertSame([], $this->lambda()->invocations);
        $this->assertCount(1, $this->queue()->messagesOf(self::FAILURES));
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
     * The event as the bus received it, before the rule's target turned it into the worker's invocation.
     */
    private function eventOfTheBus(): string
    {
        return json_encode([
            'version' => '0',
            'id' => 'bus-event-1',
            'detail-type' => 'ProspectingStopped.v1',
            'source' => 'prospecter.prospecting',
            'account' => '123456789012',
            'time' => '2026-12-11T13:20:00Z',
            'region' => 'eu-west-3',
            'resources' => [],
            'detail' => ['eventId' => 'event-1', 'payload' => ['organizationId' => 'organization-1']],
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
        return ['subscription' => $subscription, 'source' => 'prospecter.prospecting.internal', 'detailType' => 'ProspectingStopped.v1', 'detail' => ['eventId' => $subscription]];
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
