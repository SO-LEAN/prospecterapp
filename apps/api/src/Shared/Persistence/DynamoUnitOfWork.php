<?php

declare(strict_types=1);

namespace App\Shared\Persistence;

use App\Shared\Messaging\AlreadyApplied;
use App\Shared\Messaging\CommitOutbox;
use App\Shared\Typed;
use Aws\DynamoDb\DynamoDbClient;
use Aws\DynamoDb\Exception\DynamoDbException;
use Prospecter\Core\SharedKernel\Application\Port\UnitOfWork;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessException;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

/**
 * What a use case writes in the tables. The unit keeps it until the outermost commit sends it in one
 * TransactWriteItems, all or nothing, with the outbox items of what the use case published (CommitOutbox). While a
 * unit is open, the table writes wait in it, one per item. The last write wins, unless it combines with the one
 * before (Write::after()). Without an open unit, a write is sent at once. A write whose condition does not hold
 * throws the refusal it carries.
 *
 * A unit discarded at one level is abandoned until its outermost level ends. What is written in the meantime, by the
 * other reactions that the event bus still calls, is thrown away too, with what they published. The unit remembers
 * each item it first read, by key, for the lock of its revision (ADR 0181), until its outermost level ends. When it
 * is held to the revision that a client read for an item, it locks that revision instead (ADR 0187). What must follow
 * the commit, such as the reactions of the `sync` delivery, runs once the outermost level ends written.
 */
final class DynamoUnitOfWork implements UnitOfWork
{
    private const int MOST_WRITES_OF_A_TRANSACTION = 100;
    private const string ABSENT = 'absent';
    private const string NO_REVISION = 'none';

    /** @var list<bool> whether each open level is committed, the outermost first */
    private array $levels = [];
    /** @var array<string, Write> keyed by item */
    private array $pending = [];
    private bool $abandoned = false;
    /** @var array<string, RevisionLock> keyed by item, the lock on the revision the unit first read */
    private array $locks = [];
    private ?RevisionRead $heldTo = null;
    /** @var list<\Closure(): void> what runs once the outermost unit is written */
    private array $afterTheCommit = [];

    public function __construct(private readonly DynamoDbClient $client, private readonly CommitOutbox $outbox, private readonly LoggerInterface $logger)
    {
    }

    public function begin(): void
    {
        $this->levels[] = false;
    }

    /**
     * @throws BusinessException the refusal a write carries, when its condition did not hold
     * @throws AlreadyApplied    when the inbox item it writes already exists: the event was applied
     * @throws ConditionFailed   when the condition of a write without a refusal did not hold, or another transaction was
     *                           writing the same items
     * @throws DynamoDbException when DynamoDB cancelled the transaction for another reason, such as a ValidationError
     */
    public function commit(): void
    {
        $level = array_key_last($this->levels) ?? throw new \LogicException('No unit of work is begun');

        if (0 === $level) {
            $this->send();
        }

        array_pop($this->levels);
        $this->levels[] = true;
    }

    public function discard(): void
    {
        if ([] === $this->levels) {
            return;
        }

        if (!array_pop($this->levels)) {
            $this->abandon();
        }

        if ([] === $this->levels) {
            $this->end();
        }
    }

    private function end(): void
    {
        $afterTheCommit = $this->abandoned ? [] : $this->afterTheCommit;
        $this->abandoned = false;
        $this->locks = [];
        $this->outbox->clear();
        $this->afterTheCommit = [];

        foreach ($afterTheCommit as $work) {
            $work();
        }
    }

    /**
     * Outside a unit, a publication counts as a commit of its own, and its outbox is written at once.
     */
    public function sendTheOutboxOutsideAUnit(): void
    {
        if ([] === $this->levels) {
            $this->write();
        }
    }

    /**
     * Runs the work once the outermost unit is written, outside any unit, or at once when no unit is open. A unit thrown
     * away never runs it.
     *
     * @param \Closure(): void $work
     */
    public function afterTheCommit(\Closure $work): void
    {
        if ([] === $this->levels) {
            $work();

            return;
        }

        $this->afterTheCommit[] = $work;
    }

    /**
     * Keeps the writes in the open unit, or sends them at once when no unit is open.
     */
    public function write(Write ...$writes): void
    {
        $this->begin();

        try {
            $this->keep(...$writes);
            $this->commit();
        } finally {
            $this->discard();
        }
    }

    private function keep(Write ...$writes): void
    {
        if ($this->abandoned) {
            return;
        }

        foreach ($writes as $write) {
            $this->pending[$write->item()] = $write->after($this->pending[$write->item()] ?? null);
        }
    }

    /**
     * What the open unit is about to put or delete on an item. A read sees it before it is sent.
     */
    public function pendingWriteOn(string $table, string $pk, string $sk): ?Write
    {
        $pending = $this->pending[Write::itemOf($table, $pk, $sk)] ?? null;

        return true === $pending?->replacesTheItem() ? $pending : null;
    }

    /**
     * Holds an item's save to the revision that its client read, until released. A unit's first read of that item then
     * locks this revision instead of the one it reads (ADR 0187).
     */
    public function holdTo(RevisionRead $read): void
    {
        $this->heldTo = $read;
    }

    public function release(): void
    {
        $this->heldTo = null;
    }

    /**
     * While a unit is open, records an item read from its table. The first read wins: the lock of its revision holds to
     * it (ADR 0181).
     *
     * @param array<string, mixed>|null $item null when the item is absent
     */
    public function noteRead(string $table, string $pk, string $sk, ?array $item): void
    {
        if ([] === $this->levels) {
            return;
        }

        $this->locks[Write::itemOf($table, $pk, $sk)] ??= $this->isHeld($table, $pk, $sk) ? RevisionLock::at($this->heldTo->revision) : RevisionLock::on($item);
    }

    /**
     * @phpstan-assert-if-true !null $this->heldTo
     */
    private function isHeld(string $table, string $pk, string $sk): bool
    {
        return null !== $this->heldTo && Write::itemOf($table, $pk, $sk) === Write::itemOf($this->heldTo->table, $this->heldTo->pk, $this->heldTo->sk);
    }

    /**
     * The lock on the revision of an item that the open unit read, or null when it read none.
     */
    public function lockOn(string $table, string $pk, string $sk): ?RevisionLock
    {
        return $this->locks[Write::itemOf($table, $pk, $sk)] ?? null;
    }

    /**
     * @return list<Write> what the open unit is about to put or delete in a table
     */
    public function pendingWritesOn(string $table): array
    {
        return array_values(array_filter($this->pending, static fn (Write $write): bool => $table === $write->table && $write->replacesTheItem()));
    }

    private function send(): void
    {
        if ($this->abandoned) {
            throw new \LogicException('The unit of work was discarded: nothing of it is written');
        }

        $writes = [...array_values($this->pending), ...$this->outbox->writes()];
        $this->pending = [];

        if ([] === $writes) {
            return;
        }

        if (count($writes) > self::MOST_WRITES_OF_A_TRANSACTION) {
            throw new \LogicException(sprintf('A unit of work writes at most %d items at once, not %d', self::MOST_WRITES_OF_A_TRANSACTION, count($writes)));
        }

        try {
            $this->client->transactWriteItems(['TransactItems' => array_map(static fn (Write $write): array => $write->operation, $writes)]);
        } catch (DynamoDbException $failure) {
            throw 'TransactionCanceledException' === $failure->getAwsErrorCode() ? $this->refusalOf($failure, $writes) : $failure;
        }
    }

    /**
     * What a cancelled transaction throws, by the reason DynamoDB gives for each write:
     * - a failed condition whose write carries a refusal: that refusal, such as a value another request took meanwhile;
     * - another conflict with what another request wrote: ConditionFailed, a change made meanwhile (ADR 0181);
     * - any other reason, such as a ValidationError: the cancellation as DynamoDB gave it, a technical failure.
     * A business refusal is logged, because the rules should have refused it before the commit. A technical failure is
     * logged too, because nothing else says why it happened. A failed revision lock is logged, because a change made
     * meanwhile on an aggregate should be rare. Any other failed condition without a refusal, such as a fact replaced,
     * is logged as a warning, to measure how often it happens. A `TransactionConflict` is never logged.
     *
     * @param list<Write> $writes
     */
    private function refusalOf(DynamoDbException $failure, array $writes): \Throwable
    {
        $reasons = ConditionFailed::reasonsIn($failure);

        if (!ConditionFailed::isAConflict($reasons)) {
            $this->logCancellation($failure, $writes);

            return $failure;
        }

        $cancelled = ConditionFailed::in($failure);
        $refusal = array_find(array_map(static fn (int $position): ?\Closure => $writes[$position]->refusal, $cancelled->failedWrites), static fn (?\Closure $refusal): bool => null !== $refusal);

        if (null === $refusal) {
            if ([] !== $cancelled->failedWrites) {
                $this->logCancellation($failure, $writes, self::anyRevisionLockFailed($cancelled, $writes) ? LogLevel::ERROR : LogLevel::WARNING);
            }

            return $cancelled;
        }

        $thrown = $refusal($cancelled);

        if ($thrown instanceof BusinessException) {
            $this->logCancellation($failure, $writes);
        }

        return $thrown;
    }

    /**
     * @param list<Write> $writes
     */
    private static function anyRevisionLockFailed(ConditionFailed $cancelled, array $writes): bool
    {
        return array_any($cancelled->failedWrites, static fn (int $position): bool => null !== $writes[$position]->lock);
    }

    /**
     * Logs each write's keys and reason, without the values the keys may hold (an email, a link): only their kind, the
     * key's part before its first `#`. A failed revision lock also gives the revision it read and the one stored.
     *
     * @param list<Write> $writes
     */
    private function logCancellation(DynamoDbException $failure, array $writes, string $level = LogLevel::ERROR): void
    {
        $this->logger->log($level, 'A transaction was cancelled', ['writes' => array_map(
            self::described(...),
            $writes,
            ConditionFailed::reasonsIn($failure),
            ConditionFailed::storedItemsIn($failure),
        )]);
    }

    /**
     * @param array<string, mixed>|null $stored
     *
     * @return array<string, mixed>
     */
    private static function described(Write $write, ?string $reason, ?array $stored): array
    {
        $described = ['table' => $write->table, 'pk' => self::kindOf($write->pk), 'sk' => self::kindOf($write->sk), 'reason' => $reason];

        if (null === $write->lock || ConditionFailed::CONDITION_FAILED !== $reason) {
            return $described;
        }

        return $described + ['read' => $write->lock->revision ?? self::ABSENT, 'stored' => self::revisionOf($stored)];
    }

    /**
     * The revision of an item as DynamoDB gives it: a number, `absent` without the item, `none` without a revision, or
     * the attribute as given when it is not a number.
     *
     * @param array<string, mixed>|null $stored
     */
    private static function revisionOf(?array $stored): int|string|array
    {
        if (null === $stored) {
            return self::ABSENT;
        }

        $revision = $stored[Revision::ATTRIBUTE] ?? null;

        if (null === $revision) {
            return self::NO_REVISION;
        }

        $typed = Typed::document($revision);

        return isset($typed['N']) ? (int) Typed::string($typed['N']) : $typed;
    }

    private static function kindOf(string $key): string
    {
        return strstr($key, '#', before_needle: true) ?: $key;
    }

    private function abandon(): void
    {
        $this->abandoned = true;
        $this->pending = [];
    }
}
