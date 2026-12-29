<?php

declare(strict_types=1);

namespace App\Shared\Persistence;

use App\Shared\Migration\Migration;
use Aws\DynamoDb\DynamoDbClient;
use Aws\DynamoDb\Marshaler;
use Psr\Clock\ClockInterface;

/**
 * The migrations an instance ran, each one kept in its own context's table.
 */
final readonly class MigrationRegistry
{
    private const string PARTITION = 'MIGRATION';

    /**
     * @param array<string, string> $tables each context's table name
     */
    public function __construct(
        private array $tables,
        private DynamoDbClient $client,
        private Marshaler $marshaler,
        private ClockInterface $clock,
    ) {
    }

    public function hasRun(Migration $migration): bool
    {
        $key = $this->marshaler->marshalItem(['PK' => self::PARTITION, 'SK' => $migration->version()]);

        return null !== $this->client->getItem(['TableName' => $this->tableOf($migration), 'Key' => $key, 'ConsistentRead' => true])['Item'];
    }

    public function record(Migration $migration): void
    {
        $this->client->putItem(['TableName' => $this->tableOf($migration), 'Item' => $this->marshaler->marshalItem([
            'PK' => self::PARTITION,
            'SK' => $migration->version(),
            'description' => $migration->description(),
            'ranAt' => Documents::moment($this->clock->now()),
        ])]);
    }

    private function tableOf(Migration $migration): string
    {
        return $this->tables[$migration->context()] ?? throw new \LogicException(sprintf('The context %s has no table to keep its migrations: config/tables.json does not declare it', $migration->context()));
    }
}
