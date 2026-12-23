<?php

declare(strict_types=1);

namespace App\Shared\Persistence;

use App\Shared\Typed;
use Aws\DynamoDb\DynamoDbClient;
use Aws\DynamoDb\Exception\DynamoDbException;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * @phpstan-type Index array{partition: string, sort: string, projection: string}
 */
final readonly class Tables
{
    private const string EXPIRES_AT = 'expiresAt';

    public function __construct(
        private DynamoDbClient $client,
        #[Target]
        private Table $accountsTable,
        #[Target]
        private Table $personalDataTable,
        #[Target]
        private Table $prospectingTable,
        #[Target]
        private Table $reportingTable,
        #[Target]
        private Table $connectorsTable,
        #[Target]
        private Table $campaignsTable,
        #[Target]
        private Table $bookingTable,
        #[Target]
        private Table $salesTable,
        private AccountSecrets $accountSecrets,
        private string $declaration,
    ) {
    }

    /**
     * It also forgets the secrets that the accounts gave, since their items are gone with the tables (ADR 0125).
     */
    public function recreate(): void
    {
        $this->accountSecrets->forgetEvery();

        foreach ($this->names() as $name) {
            $this->drop($name);
        }

        $declaration = $this->declared();

        foreach ($this->tables() as $context => $table) {
            $this->create($table->name, $this->indexesOf($declaration, $context), self::publishes($declaration, $context));
        }
    }

    /**
     * It also forgets the secrets that the accounts gave, since the items that name them are gone.
     */
    public function empty(): void
    {
        $this->accountSecrets->forgetEvery();

        foreach ($this->tables() as $table) {
            $table->batch([], array_map(static fn (array $item): array => [Typed::string($item['PK']), Typed::string($item['SK'])], $table->scan('')));
        }
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_values(array_map(static fn (Table $table): string => $table->name, $this->tables()));
    }

    /**
     * @return list<Table> the tables of the contexts that publish, those that keep an outbox
     */
    public function thatPublish(): array
    {
        $declaration = $this->declared();

        return array_values(array_filter($this->tables(), static fn (string $context): bool => self::publishes($declaration, $context), \ARRAY_FILTER_USE_KEY));
    }

    /**
     * @return array<string, Table> keyed by the context the declaration names
     */
    private function tables(): array
    {
        return [
            'accounts' => $this->accountsTable,
            'personal-data' => $this->personalDataTable,
            'prospecting' => $this->prospectingTable,
            'reporting' => $this->reportingTable,
            'connectors' => $this->connectorsTable,
            'campaigns' => $this->campaignsTable,
            'booking' => $this->bookingTable,
            'sales' => $this->salesTable,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function declared(): array
    {
        return Typed::document(json_decode((string) file_get_contents($this->declaration), true, flags: \JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<string, mixed> $declaration
     *
     * @return array<string, Index> the context's indexes, keyed by name
     */
    private function indexesOf(array $declaration, string $context): array
    {
        $shapes = Typed::document($declaration['indexes']);
        $names = Typed::strings(self::tableOf($declaration, $context)['indexes']);

        return array_combine($names, array_map(static fn (string $name): array => self::indexShaped(Typed::document($shapes[$name])), $names));
    }

    /**
     * @param array<string, mixed> $declaration
     */
    private static function publishes(array $declaration, string $context): bool
    {
        return Typed::bool(self::tableOf($declaration, $context)['publishes']);
    }

    /**
     * @param array<string, mixed> $declaration
     *
     * @return array<string, mixed>
     */
    private static function tableOf(array $declaration, string $context): array
    {
        return Typed::document(Typed::document($declaration['tables'])[$context]);
    }

    /**
     * @param array<string, mixed> $declared
     *
     * @return Index
     */
    private static function indexShaped(array $declared): array
    {
        return ['partition' => Typed::string($declared['partition']), 'sort' => Typed::string($declared['sort']), 'projection' => Typed::string($declared['projection'])];
    }

    private function drop(string $name): void
    {
        try {
            $this->client->deleteTable(['TableName' => $name]);
            $this->client->waitUntil('TableNotExists', ['TableName' => $name]);
        } catch (DynamoDbException $failure) {
            if ('ResourceNotFoundException' !== $failure->getAwsErrorCode()) {
                throw $failure;
            }
        }
    }

    /**
     * @param array<string, Index> $indexes
     */
    private function create(string $name, array $indexes, bool $publishes): void
    {
        $this->client->createTable([
            'TableName' => $name,
            'BillingMode' => 'PAY_PER_REQUEST',
            'AttributeDefinitions' => array_map(static fn (string $key): array => ['AttributeName' => $key, 'AttributeType' => 'S'], self::keysOf($indexes)),
            'KeySchema' => self::keySchema('PK', 'SK'),
            'GlobalSecondaryIndexes' => self::secondaryIndexes($indexes),
        ] + ($publishes ? ['StreamSpecification' => ['StreamEnabled' => true, 'StreamViewType' => 'NEW_IMAGE']] : []));
        $this->client->waitUntil('TableExists', ['TableName' => $name]);
        $this->client->updateTimeToLive(['TableName' => $name, 'TimeToLiveSpecification' => ['Enabled' => true, 'AttributeName' => self::EXPIRES_AT]]);
    }

    /**
     * @param array<string, Index> $indexes
     *
     * @return list<string> the table's key attributes and those of its indexes
     */
    private static function keysOf(array $indexes): array
    {
        $keys = ['PK', 'SK'];

        foreach ($indexes as $index) {
            array_push($keys, $index['partition'], $index['sort']);
        }

        return $keys;
    }

    /**
     * @param array<string, Index> $indexes
     *
     * @return list<array{IndexName: string, KeySchema: list<array{AttributeName: string, KeyType: 'HASH'|'RANGE'}>, Projection: array{ProjectionType: string}}>
     */
    private static function secondaryIndexes(array $indexes): array
    {
        return array_map(
            static fn (string $name, array $index): array => ['IndexName' => $name, 'KeySchema' => self::keySchema($index['partition'], $index['sort']), 'Projection' => ['ProjectionType' => $index['projection']]],
            array_keys($indexes),
            $indexes,
        );
    }

    /**
     * @return list<array{AttributeName: string, KeyType: 'HASH'|'RANGE'}>
     */
    private static function keySchema(string $partition, string $sort): array
    {
        return [['AttributeName' => $partition, 'KeyType' => 'HASH'], ['AttributeName' => $sort, 'KeyType' => 'RANGE']];
    }
}
