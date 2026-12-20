<?php

declare(strict_types=1);

namespace App\Consistency;

use App\Shared\Typed;
use Aws\CommandInterface;
use Aws\DynamoDb\DynamoDbClient;
use GuzzleHttp\Promise\PromiseInterface;
use Psr\Http\Message\RequestInterface;

/**
 * Measures a read through the DynamoDB client's middleware, which it adds for the read only.
 */
final readonly class ReadMeter
{
    private const string MIDDLEWARE = 'read-meter';
    private const int NANOSECONDS_PER_MILLISECOND = 1_000_000;

    public function __construct(private DynamoDbClient $client)
    {
    }

    public function measure(\Closure $read): ReadMeasure
    {
        $tally = new ReadTally();
        $handlers = $this->client->getHandlerList();
        $handlers->appendInit(static fn (callable $handler): \Closure => static function (CommandInterface $command, ?RequestInterface $request = null) use ($handler, $tally): PromiseInterface {
            $tally->asked($command);

            return Typed::object($handler($command, $request), PromiseInterface::class)->then($tally->answered(...));
        }, self::MIDDLEWARE);

        $start = hrtime(true);

        try {
            $read();
        } finally {
            $handlers->remove(self::MIDDLEWARE);
        }

        return new ReadMeasure((hrtime(true) - $start) / self::NANOSECONDS_PER_MILLISECOND, $tally->requests, $tally->capacityUnits);
    }
}
