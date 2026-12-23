<?php

declare(strict_types=1);

namespace App\Shared\Persistence;

use App\Shared\Typed;
use Aws\DynamoDb\Exception\DynamoDbException;
use Prospecter\Core\SharedKernel\Domain\Exception\ChangedMeanwhile;

/**
 * Another request wrote the same items meanwhile: a condition no longer held, or another transaction wrote them
 * (`TransactionConflict`). Nothing was written.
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
     * Any other reason is a technical failure.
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
     * When the command does not run again, what it read changed meanwhile (ADR 0181).
     */
    public function asRefusal(): ChangedMeanwhile
    {
        return ChangedMeanwhile::sinceRead($this);
    }
}
