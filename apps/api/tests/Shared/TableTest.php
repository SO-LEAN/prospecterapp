<?php

declare(strict_types=1);

namespace Tests\App\Shared;

use App\Shared\Persistence\Table;
use App\Shared\Persistence\Write;
use Tests\App\Base\ApiTestCase;

class TableTest extends ApiTestCase
{
    private Table $table;

    protected function setUp(): void
    {
        parent::setUp();
        $this->table = self::tableOf('accounts');
    }

    public function testTheItemsAreReadInTheOrderOfTheirPartitions(): void
    {
        $this->storedNames('Ada', 'Grace');

        $found = $this->table->itemsInTheOrderOf(['TEST#grace', 'TEST#ada'], 'TEST');

        $this->assertSame(['Grace', 'Ada'], self::namesOf($found));
    }

    public function testAPartitionWithoutAnItemIsLeftOut(): void
    {
        $this->storedNames('Ada');

        $found = $this->table->itemsInTheOrderOf(['TEST#alan', 'TEST#ada'], 'TEST');

        $this->assertSame(['Ada'], self::namesOf($found));
    }

    public function testThePartitionsItemsAreCountedWithoutAnIndex(): void
    {
        $this->table->transact([
            $this->table->putting(['PK' => 'TEST#names', 'SK' => 'ada', 'name' => 'Ada']),
            $this->table->putting(['PK' => 'TEST#names', 'SK' => 'grace', 'name' => 'Grace']),
            $this->table->putting(['PK' => 'TEST#others', 'SK' => 'alan', 'name' => 'Alan']),
        ]);

        $this->assertSame(2, $this->table->count('TEST#names'));
    }

    public function testARangeIsReadFromItsUpperBoundToAtMostTheLimit(): void
    {
        $this->storedSortKeys('a', 'b', 'c', 'd', 'e');

        $found = $this->table->queryBetween('TEST#names', null, 'b', 'd', limit: 2, descending: true);

        $this->assertSame(['d', 'c'], array_column($found, 'SK'));
    }

    public function testARangeIsReadFromItsLowerBoundToAtMostTheLimit(): void
    {
        $this->storedSortKeys('a', 'b', 'c', 'd', 'e');

        $found = $this->table->queryBetween('TEST#names', null, 'b', 'd', limit: 2);

        $this->assertSame(['b', 'c'], array_column($found, 'SK'));
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return list<mixed>
     */
    private static function namesOf(array $items): array
    {
        return array_map(static fn (array $item): mixed => $item['name'] ?? null, $items);
    }

    private function storedSortKeys(string ...$sortKeys): void
    {
        $this->table->transact(array_map(fn (string $sortKey): Write => $this->table->putting(['PK' => 'TEST#names', 'SK' => $sortKey]), array_values($sortKeys)));
    }

    private function storedNames(string ...$names): void
    {
        $this->table->transact(array_map(fn (string $name): Write => $this->table->putting(['PK' => 'TEST#'.strtolower($name), 'SK' => 'TEST', 'name' => $name]), array_values($names)));
    }
}
