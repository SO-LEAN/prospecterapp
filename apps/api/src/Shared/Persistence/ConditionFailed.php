<?php

declare(strict_types=1);

namespace App\Shared\Persistence;

use App\Shared\Typed;
use Aws\DynamoDb\Exception\DynamoDbException;
use Prospecter\Core\SharedKernel\Domain\Exception\ChangedMeanwhile;

/**
 * A transaction was cancelled because another request wrote the same items meanwhile. Nothing was written. Either a
 * write's condition no longer held and that write carries no refusal to throw instead, or another transaction was
 * writing the same items (`TransactionConflict`).
 */
final class ConditionFailed extends \RuntimeException
{
    public const string CONDITION_FAILED = 'ConditionalCheckFailed';
    private const string NO_REASON = 'None';
    private const array CONFLICTS = [self::CONDITION_FAILED, 'TransactionConflict'];

    /**
     * @param list<int> $failedWrites the positions of the writes whose condition did not hold
     */
    private function __construct(public readonly array $failedWrites, DynamoDbException $previous)
    {
        parent::__construct('A condition of the transaction did not hold', previous: $previous);
    }

    public static function in(DynamoDbException $cancelled): self
    {
        return new self(array_keys(array_filter(self::reasonsIn($cancelled), static fn (string $reason): bool => self::CONDITION_FAILED === $reason)), $cancelled);
    }

    /**
     * @return list<string> the reason DynamoDB gives for each write of a cancelled transaction, by position
     */
    public static function reasonsIn(DynamoDbException $cancelled): array
    {
        return array_map(static fn (array $reason): string => Typed::string($reason['Code'] ?? self::NO_REASON), Typed::documents($cancelled->get('CancellationReasons') ?? []));
    }

    /**
     * @return list<array<string, mixed>|null> each write's item as stored, as DynamoDB gives it, by position. A write
     *                                         gets it only when its condition failed and it asked for it
     *                                         (`ReturnValuesOnConditionCheckFailure`), and only when the item exists.
     */
    public static function storedItemsIn(DynamoDbException $cancelled): array
    {
        return array_map(static fn (array $reason): ?array => isset($reason['Item']) ? Typed::document($reason['Item']) : null, Typed::documents($cancelled->get('CancellationReasons') ?? []));
    }

    /**
     * Whether the transaction was cancelled by what another request wrote meanwhile: a condition that no longer holds,
     * or another transaction on the same items (`TransactionConflict`). Any other reason is a technical failure.
     *
     * @param list<string> $reasons
     */
    public static function isAConflict(array $reasons): bool
    {
        return self::anyIsAConflict($reasons) && self::allAreConflictsOrNone($reasons);
    }

    /**
     * @param list<string> $reasons
     */
    private static function anyIsAConflict(array $reasons): bool
    {
        return [] !== array_intersect($reasons, self::CONFLICTS);
    }

    /**
     * @param list<string> $reasons
     */
    private static function allAreConflictsOrNone(array $reasons): bool
    {
        return array_all($reasons, static fn (string $reason): bool => self::NO_REASON === $reason || in_array($reason, self::CONFLICTS, true));
    }

    /**
     * The domain refusal that this cancellation stands for, when the command does not run again: what the command read
     * changed in the meantime (ADR 0181).
     */
    public function asRefusal(): ChangedMeanwhile
    {
        return ChangedMeanwhile::sinceRead($this);
    }
}
