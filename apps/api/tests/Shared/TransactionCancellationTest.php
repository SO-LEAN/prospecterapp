<?php

declare(strict_types=1);

namespace Tests\App\Shared;

use App\Shared\Identities;
use App\Shared\Messaging\AlreadyApplied;
use App\Shared\Messaging\CommitOutbox;
use App\Shared\Persistence\ConditionFailed;
use App\Shared\Persistence\DynamoUnitOfWork;
use App\Shared\Persistence\RevisionLock;
use App\Shared\Persistence\Write;
use App\Shared\Typed;
use Aws\Command;
use Aws\CommandInterface;
use Aws\DynamoDb\DynamoDbClient;
use Aws\DynamoDb\Exception\DynamoDbException;
use Aws\DynamoDb\Marshaler;
use Aws\MockHandler;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\SharedKernel\Domain\Contact\EmailAlreadyUsed;
use Psr\Log\LogLevel;
use Symfony\Component\Clock\MockClock;
use Tests\App\Double\InMemoryLogger;

/**
 * What a cancelled transaction becomes, by the reason DynamoDB gives for each of its writes.
 */
class TransactionCancellationTest extends TestCase
{
    private MockHandler $dynamoDb;
    private InMemoryLogger $logger;
    private DynamoUnitOfWork $unitOfWork;

    protected function setUp(): void
    {
        $this->dynamoDb = new MockHandler();
        $this->logger = new InMemoryLogger();
        $client = new DynamoDbClient(['region' => 'eu-west-3', 'credentials' => ['key' => 'test', 'secret' => 'test'], 'handler' => $this->dynamoDb]);
        $this->unitOfWork = new DynamoUnitOfWork($client, new CommitOutbox([], new Marshaler(), new Identities(), new MockClock('2026-10-15 09:00 UTC')), $this->logger);
    }

    public function testACancellationWithoutAFailedConditionIsATechnicalFailureLoggedByItsKeysAndReasons(): void
    {
        $this->dynamoDb->append($this->cancelledFor('None', 'ValidationError'));

        try {
            $this->unitOfWork->write($this->revisionOfThePerson(), $this->putOfTheEmail());
            $this->fail('The cancellation was expected to be thrown');
        } catch (DynamoDbException $failure) {
            $this->assertSame('TransactionCanceledException', $failure->getAwsErrorCode());
        }

        $this->assertSame([[
            'level' => LogLevel::ERROR,
            'message' => 'A transaction was cancelled',
            'context' => ['writes' => [
                ['table' => 'personal-data', 'pk' => 'PERSON', 'sk' => 'PERSON', 'reason' => 'None'],
                ['table' => 'personal-data', 'pk' => 'EMAIL', 'sk' => 'EMAIL', 'reason' => 'ValidationError'],
            ]],
        ]], $this->logger->records);
    }

    public function testACancellationWhoseWritesAllHoldIsATechnicalFailure(): void
    {
        $this->dynamoDb->append($this->cancelledFor('None', 'None'));

        $this->expectExceptionObject(new DynamoDbException('Transaction cancelled', new Command('TransactWriteItems')));

        try {
            $this->unitOfWork->write($this->revisionOfThePerson(), $this->putOfTheEmail());
        } finally {
            $this->assertCount(1, $this->logger->records);
        }
    }

    public function testAFailedConditionBesideAnotherFailureIsATechnicalFailure(): void
    {
        $this->dynamoDb->append($this->cancelledFor('ConditionalCheckFailed', 'ValidationError'));

        try {
            $this->unitOfWork->write($this->revisionOfThePerson(), $this->putOfTheEmail());
            $this->fail('The cancellation was expected to be thrown');
        } catch (DynamoDbException $failure) {
            $this->assertSame('TransactionCanceledException', $failure->getAwsErrorCode());
        }

        $this->assertSame([
            ['table' => 'personal-data', 'pk' => 'PERSON', 'sk' => 'PERSON', 'reason' => 'ConditionalCheckFailed', 'read' => 3, 'stored' => 'absent'],
            ['table' => 'personal-data', 'pk' => 'EMAIL', 'sk' => 'EMAIL', 'reason' => 'ValidationError'],
        ], $this->logger->records[0]['context']['writes'] ?? null);
    }

    public function testARevisionChangedMeanwhileIsAConflictLoggedAsAnErrorWithTheRevisionReadAndTheOneStored(): void
    {
        $this->dynamoDb->append($this->cancelledFor(['Code' => 'ConditionalCheckFailed', 'Item' => ['PK' => ['S' => 'PERSON#01900000-0000-7000-8000-000000000001'], 'revision' => ['N' => '4']]], ['Code' => 'None']));

        try {
            $this->unitOfWork->write($this->revisionOfThePerson(), $this->putOfTheEmail());
            $this->fail('The conflict was expected to be thrown');
        } catch (ConditionFailed $conflict) {
            $this->assertSame([0], $conflict->failedWrites);
        }

        $this->assertSame([[
            'level' => LogLevel::ERROR,
            'message' => 'A transaction was cancelled',
            'context' => ['writes' => [
                ['table' => 'personal-data', 'pk' => 'PERSON', 'sk' => 'PERSON', 'reason' => 'ConditionalCheckFailed', 'read' => 3, 'stored' => 4],
                ['table' => 'personal-data', 'pk' => 'EMAIL', 'sk' => 'EMAIL', 'reason' => 'None'],
            ]],
        ]], $this->logger->records);
    }

    public function testARevisionReadAbsentAndCreatedMeanwhileIsLoggedSo(): void
    {
        $this->dynamoDb->append($this->cancelledFor(['Code' => 'ConditionalCheckFailed', 'Item' => ['revision' => ['N' => '1']]], 'None'));

        try {
            $this->unitOfWork->write($this->revisionOfThePerson(RevisionLock::on(null)), $this->putOfTheEmail());
        } catch (ConditionFailed) {
        }

        $this->assertSame(['read' => 'absent', 'stored' => 1], $this->revisionsLoggedForThePerson());
    }

    public function testARevisionLockOnAnItemStoredWithoutARevisionIsLoggedSo(): void
    {
        $this->dynamoDb->append($this->cancelledFor(['Code' => 'ConditionalCheckFailed', 'Item' => ['PK' => ['S' => 'PERSON#01900000-0000-7000-8000-000000000001']]], 'None'));

        try {
            $this->unitOfWork->write($this->revisionOfThePerson(), $this->putOfTheEmail());
        } catch (ConditionFailed) {
        }

        $this->assertSame(['read' => 3, 'stored' => 'none'], $this->revisionsLoggedForThePerson());
    }

    public function testARevisionStoredAsAnotherTypeThanANumberIsLoggedAsStored(): void
    {
        $this->dynamoDb->append($this->cancelledFor(['Code' => 'ConditionalCheckFailed', 'Item' => ['revision' => ['S' => '3']]], 'None'));

        try {
            $this->unitOfWork->write($this->revisionOfThePerson(), $this->putOfTheEmail());
        } catch (ConditionFailed) {
        }

        $this->assertSame(['read' => 3, 'stored' => ['S' => '3']], $this->revisionsLoggedForThePerson());
    }

    public function testAFailedConditionOfAWriteHoldingNoRevisionIsAConflictLoggedAsAWarning(): void
    {
        $this->dynamoDb->append($this->cancelledFor('None', 'ConditionalCheckFailed'));

        try {
            $this->unitOfWork->write($this->revisionOfThePerson(), $this->putOfTheEmail());
            $this->fail('The conflict was expected to be thrown');
        } catch (ConditionFailed $conflict) {
            $this->assertSame([1], $conflict->failedWrites);
        }

        $this->assertSame([[
            'level' => LogLevel::WARNING,
            'message' => 'A transaction was cancelled',
            'context' => ['writes' => [
                ['table' => 'personal-data', 'pk' => 'PERSON', 'sk' => 'PERSON', 'reason' => 'None'],
                ['table' => 'personal-data', 'pk' => 'EMAIL', 'sk' => 'EMAIL', 'reason' => 'ConditionalCheckFailed'],
            ]],
        ]], $this->logger->records);
    }

    public function testAValueTakenMeanwhileIsTheRefusalItsWriteCarriesLoggedByItsKeysAndReasons(): void
    {
        $this->dynamoDb->append($this->cancelledFor('None', 'ConditionalCheckFailed'));

        try {
            $this->unitOfWork->write($this->revisionOfThePerson(), $this->putOfTheEmail(EmailAlreadyUsed::byAnother(...)));
            $this->fail('The refusal was expected to be thrown');
        } catch (EmailAlreadyUsed $refusal) {
            $this->assertInstanceOf(ConditionFailed::class, $refusal->getPrevious());
        }

        $this->assertSame([[
            'level' => LogLevel::ERROR,
            'message' => 'A transaction was cancelled',
            'context' => ['writes' => [
                ['table' => 'personal-data', 'pk' => 'PERSON', 'sk' => 'PERSON', 'reason' => 'None'],
                ['table' => 'personal-data', 'pk' => 'EMAIL', 'sk' => 'EMAIL', 'reason' => 'ConditionalCheckFailed'],
            ]],
        ]], $this->logger->records);
    }

    public function testATransactionInConflictWithAnotherIsAConflictLeftUnlogged(): void
    {
        $this->dynamoDb->append($this->cancelledFor('TransactionConflict', 'None'));

        try {
            $this->unitOfWork->write($this->revisionOfThePerson(), $this->putOfTheEmail());
            $this->fail('The conflict was expected to be thrown');
        } catch (ConditionFailed $conflict) {
            $this->assertSame([], $conflict->failedWrites);
        }

        $this->assertSame([], $this->logger->records);
    }

    public function testADeliveryAlreadyAppliedIsLeftUnlogged(): void
    {
        $this->dynamoDb->append($this->cancelledFor('None', 'ConditionalCheckFailed'));

        try {
            $this->unitOfWork->write($this->revisionOfThePerson(), $this->putOfTheEmail(static fn (ConditionFailed $cancelled): AlreadyApplied => AlreadyApplied::by('a-subscription', 'INBOX#1', $cancelled)));
            $this->fail('The delivery was expected to be found applied');
        } catch (AlreadyApplied) {
            $this->assertSame([], $this->logger->records);
        }
    }

    /**
     * @return array<string, mixed> the revision read and the one stored, as logged for the person's write
     */
    private function revisionsLoggedForThePerson(): array
    {
        $writes = Typed::documents(Typed::document($this->logger->records[0]['context'] ?? [])['writes'] ?? []);

        return array_intersect_key($writes[0] ?? [], ['read' => true, 'stored' => true]);
    }

    private function revisionOfThePerson(?RevisionLock $lock = null): Write
    {
        $lock ??= RevisionLock::at(3);

        return new Write('personal-data', 'PERSON#01900000-0000-7000-8000-000000000001', 'PERSON', ['Put' => ['TableName' => 'personal-data', 'Item' => [], 'ConditionExpression' => $lock->condition, 'ReturnValuesOnConditionCheckFailure' => 'ALL_OLD']], lock: $lock);
    }

    /**
     * @param (\Closure(ConditionFailed): \Throwable)|null $refusal
     */
    private function putOfTheEmail(?\Closure $refusal = null): Write
    {
        return new Write('personal-data', 'EMAIL#01900000-0000-7000-8000-0000000000a1#membership#ada@solean-it.io', 'EMAIL', ['Put' => ['TableName' => 'personal-data', 'Item' => [], 'ConditionExpression' => 'attribute_not_exists(PK)']], $refusal);
    }

    /**
     * @param string|array<string, mixed> ...$reasons each write's reason, as its code or as DynamoDB gives it
     */
    private function cancelledFor(string|array ...$reasons): \Closure
    {
        return static fn (CommandInterface $command): DynamoDbException => new DynamoDbException('Transaction cancelled', $command, [
            'code' => 'TransactionCanceledException',
            'body' => ['CancellationReasons' => array_map(static fn (string|array $reason): array => is_string($reason) ? ['Code' => $reason] : $reason, $reasons)],
        ]);
    }
}
