<?php

declare(strict_types=1);

namespace App\Shared\Persistence;

use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKeys;

final class SearchIndexes
{
    /**
     * @return array{NAMEPK?: string, NAMESK?: string, EMAILPK?: string, EMAILSK?: string, PHONEPK?: string, PHONESK?: string}
     */
    public static function of(string $scope, SearchKeys $keys, ?PhoneNumber $phoneNumber): array
    {
        return (null === $keys->name ? [] : self::inTheNames($scope, $keys->name))
            + (null === $keys->email ? [] : ['EMAILPK' => $scope, 'EMAILSK' => (string) $keys->email])
            + (null === $phoneNumber ? [] : ['PHONEPK' => $scope, 'PHONESK' => $phoneNumber->value]);
    }

    /**
     * On an item beside the aggregate's, with the same partition key, the key is a person's first name (ADR 0149)
     * or an organization's city.
     *
     * @return array{NAMEPK: string, NAMESK: string}
     */
    public static function inTheNames(string $scope, SearchKey $name): array
    {
        return ['NAMEPK' => $scope, 'NAMESK' => (string) $name];
    }

    /**
     * @return list<string>
     */
    public static function withPhoneNumber(Table $table, string $scope, PhoneNumber $phoneNumber): array
    {
        return $table->keysAt(Table::BY_PHONE, $scope, $phoneNumber->value);
    }

    /**
     * The keys come newest first, because UUID v7 keys descend.
     *
     * @return list<string>
     */
    public static function found(Table $table, string $scope, SearchKey $search, ?string $before, int $max): array
    {
        return self::foundIn([Table::BY_NAME, Table::BY_EMAIL], $table, $scope, $search, $before, $max);
    }

    /**
     * It searches the names only, for a reader who does not search the emails (ADR 0129).
     *
     * @return list<string>
     */
    public static function foundByName(Table $table, string $scope, SearchKey $search, ?string $before, int $max): array
    {
        return self::foundIn([Table::BY_NAME], $table, $scope, $search, $before, $max);
    }

    /**
     * @param list<string> $indexes
     *
     * @return list<string>
     */
    private static function foundIn(array $indexes, Table $table, string $scope, SearchKey $search, ?string $before, int $max): array
    {
        $keys = array_unique(array_merge(...array_map(static fn (string $index): array => $table->keysBeginningWith($index, $scope, (string) $search), $indexes)));
        rsort($keys, SORT_STRING);

        return array_slice(array_values(array_filter($keys, static fn (string $key): bool => null === $before || $key < $before)), 0, $max);
    }
}
