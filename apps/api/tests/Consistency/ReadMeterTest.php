<?php

declare(strict_types=1);

namespace Tests\App\Consistency;

use App\Consistency\ReadMeter;
use App\Shared\Persistence\Table;
use Aws\DynamoDb\DynamoDbClient;
use Tests\App\Base\ApiTestCase;

/**
 * The meter measures a read: how long it takes, how many requests it sends to DynamoDB and the read capacity they
 * consume.
 */
class ReadMeterTest extends ApiTestCase
{
    private Table $table;
    private ReadMeter $meter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->table = self::tableOf('accounts');
        $this->meter = new ReadMeter(self::service(DynamoDbClient::class));
        $this->table->transact([
            $this->table->putting(['PK' => 'TEST#names', 'SK' => 'ada', 'name' => 'Ada']),
            $this->table->putting(['PK' => 'TEST#names', 'SK' => 'grace', 'name' => 'Grace']),
        ]);
    }

    public function testAReadCountsItsRequests(): void
    {
        $measure = $this->meter->measure(function (): void {
            $this->table->query('TEST#names');
            $this->table->item('TEST#names', 'ada');
        });

        $this->assertSame(2, $measure->requests);
    }

    public function testAReadAddsUpTheCapacityItsRequestsConsume(): void
    {
        $measure = $this->meter->measure(function (): void {
            $this->table->query('TEST#names');
            $this->table->items([['TEST#names', 'ada'], ['TEST#names', 'grace']]);
        });

        $this->assertSame(1.0 + 2.0, $measure->capacityUnits, 'a consistent query of two small items, a unit; then a consistent batch of the same two, a unit each');
    }

    public function testAReadIsTimedWhole(): void
    {
        $measure = $this->meter->measure(function (): void {
            usleep(20_000);
        });

        $this->assertGreaterThanOrEqual(20.0, $measure->milliseconds);
        $this->assertLessThan(1_000.0, $measure->milliseconds, 'in milliseconds, not microseconds');
    }

    public function testTheMeterLeavesTheClientAsItWas(): void
    {
        $client = self::service(DynamoDbClient::class);
        $before = (string) $client->getHandlerList();

        $this->meter->measure(function (): void {
            $this->table->query('TEST#names');
        });

        $this->assertSame($before, (string) $client->getHandlerList());
    }
}
