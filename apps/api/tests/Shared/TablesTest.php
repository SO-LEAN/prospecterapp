<?php

declare(strict_types=1);

namespace Tests\App\Shared;

use App\Shared\Persistence\AccountSecrets;
use App\Shared\Persistence\Table;
use App\Shared\Persistence\Tables;
use App\Shared\Typed;
use Aws\DynamoDb\DynamoDbClient;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Each table is shaped as `config/tables.json` declares it. A table whose context publishes gives its new items to a
 * stream, which the relay reads. Every table forgets an item past its `expiresAt`. Emptied, the tables keep their
 * streams, so the relay goes on reading them.
 */
#[Group('api')]
class TablesTest extends KernelTestCase
{
    public function testATableForgetsTheItemsExpired(): void
    {
        $tables = $this->tables();
        $tables->recreate();

        foreach ($tables->names() as $name) {
            $this->assertSame('expiresAt', Typed::document($this->client()->describeTimeToLive(['TableName' => $name])['TimeToLiveDescription'])['AttributeName'] ?? null, $name);
        }
    }

    public function testATableStreamsItsNewItemsWhenItsContextPublishes(): void
    {
        $tables = $this->tables();
        $tables->recreate();

        foreach ($tables->names() as $name) {
            $streamed = Typed::bool($this->declaredFor($name)['publishes']) ? ['StreamEnabled' => true, 'StreamViewType' => 'NEW_IMAGE'] : null;
            $this->assertSame($streamed, $this->describedTable($name)['StreamSpecification'] ?? null, $name);
        }
    }

    public function testTheContextsDeclaredPublishingAreThoseWhoseTablesTakeAnOutbox(): void
    {
        $publishing = array_keys(array_filter(Typed::document($this->declaration()['tables']), static fn (mixed $table): bool => Typed::bool(Typed::document($table)['publishes'])));
        $takingAnOutbox = array_keys(Typed::document(self::getContainer()->getParameter('app.context_tables')));
        sort($publishing);
        sort($takingAnOutbox);

        $this->assertSame($takingAnOutbox, $publishing);
    }

    public function testTheTablesThatPublishAreThoseOfTheContextsDeclaredPublishing(): void
    {
        $tables = $this->tables();
        $declaredPublishing = array_values(array_filter($tables->names(), fn (string $name): bool => Typed::bool($this->declaredFor($name)['publishes'])));

        $this->assertEqualsCanonicalizing($declaredPublishing, array_map(static fn (Table $table): string => $table->name, $tables->thatPublish()));
    }

    public function testAnIndexOfATableHasTheKeysAndTheProjectionTheDeclarationGivesIt(): void
    {
        $tables = $this->tables();
        $tables->recreate();

        foreach ($tables->names() as $name) {
            foreach ($this->indexesOf($name) as $index) {
                $declared = Typed::document(Typed::document($this->declaration()['indexes'])[Typed::string($index['IndexName'])]);
                $this->assertSame(
                    [[['AttributeName' => $declared['partition'], 'KeyType' => 'HASH'], ['AttributeName' => $declared['sort'], 'KeyType' => 'RANGE']], $declared['projection']],
                    [$index['KeySchema'], Typed::document($index['Projection'])['ProjectionType']],
                    $name.' '.Typed::string($index['IndexName']),
                );
            }
        }
    }

    public function testATableCarriesTheIndexesItsContextDeclaresAndNoOther(): void
    {
        $tables = $this->tables();
        $tables->recreate();

        foreach ($tables->names() as $name) {
            $carried = array_map(static fn (array $index): string => Typed::string($index['IndexName']), $this->indexesOf($name));
            sort($carried);
            $declared = Typed::strings($this->declaredFor($name)['indexes']);
            sort($declared);
            $this->assertSame($declared, $carried, $name);
        }
    }

    public function testEmptyingTheTablesRemovesTheirItemsAndKeepsTheirStreams(): void
    {
        $tables = $this->tables();
        $tables->recreate();
        $streams = $this->streamsOf($tables);

        foreach ($tables->names() as $name) {
            $this->client()->putItem(['TableName' => $name, 'Item' => ['PK' => ['S' => 'ACCOUNT#a'], 'SK' => ['S' => 'ITEM#'.$name]]]);
        }

        $tables->empty();

        foreach ($tables->names() as $name) {
            $this->assertSame([], $this->client()->scan(['TableName' => $name, 'ConsistentRead' => true])['Items'], $name);
        }
        $this->assertSame($streams, $this->streamsOf($tables));
    }

    public function testEmptyingTheTablesForgetsTheSecretsOfTheAccounts(): void
    {
        $secrets = Typed::object(self::getContainer()->get(AccountSecrets::class), AccountSecrets::class);
        $version = $secrets->put('01900000-0000-7000-8000-0000000000e1', 'google', 'a secret');

        $this->tables()->empty();

        $this->assertNull($secrets->find('01900000-0000-7000-8000-0000000000e1', 'google', $version));
    }

    /**
     * @return array<string, ?string> the stream of each table, by its name
     */
    private function streamsOf(Tables $tables): array
    {
        return array_combine($tables->names(), array_map(fn (string $name): ?string => Typed::stringOrNull($this->describedTable($name)['LatestStreamArn'] ?? null), $tables->names()));
    }

    /**
     * @return list<array<string, mixed>> the table's secondary indexes, as DynamoDB describes them
     */
    private function indexesOf(string $name): array
    {
        return Typed::documents($this->describedTable($name)['GlobalSecondaryIndexes'] ?? []);
    }

    /**
     * @return array<string, mixed>
     */
    private function describedTable(string $name): array
    {
        return Typed::document($this->client()->describeTable(['TableName' => $name])['Table']);
    }

    /**
     * @return array<string, mixed> the declaration of the context whose name ends the table's
     */
    private function declaredFor(string $name): array
    {
        $tables = Typed::document($this->declaration()['tables']);
        $context = array_find(array_keys($tables), static fn (string $context): bool => str_ends_with($name, '-'.$context));

        return Typed::document($tables[Typed::string($context)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function declaration(): array
    {
        return Typed::document(json_decode((string) file_get_contents(dirname(__DIR__, 2).'/config/tables.json'), true, flags: \JSON_THROW_ON_ERROR));
    }

    private function tables(): Tables
    {
        return Typed::object(self::getContainer()->get(Tables::class), Tables::class);
    }

    private function client(): DynamoDbClient
    {
        return Typed::object(self::getContainer()->get(DynamoDbClient::class), DynamoDbClient::class);
    }
}
