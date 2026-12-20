<?php

declare(strict_types=1);

namespace App\Consistency;

use App\Shared\Typed;
use Aws\CommandInterface;
use Aws\ResultInterface;

/**
 * Adds up a read's requests to DynamoDB as they go, and asks each one for the capacity it consumes. A query, a scan or
 * a read by key answers with its capacity, a batch or a transaction with one per table.
 */
final class ReadTally
{
    public private(set) int $requests = 0;
    public private(set) float $capacityUnits = 0.0;

    public function asked(CommandInterface $command): void
    {
        ++$this->requests;
        $command['ReturnConsumedCapacity'] = 'TOTAL';
    }

    public function answered(mixed $answer): ResultInterface
    {
        $result = Typed::object($answer, ResultInterface::class);
        $consumed = Typed::array($result['ConsumedCapacity'] ?? []);

        foreach (array_is_list($consumed) ? Typed::documents($consumed) : [Typed::document($consumed)] as $table) {
            $this->capacityUnits += Typed::float($table['CapacityUnits']);
        }

        return $result;
    }
}
