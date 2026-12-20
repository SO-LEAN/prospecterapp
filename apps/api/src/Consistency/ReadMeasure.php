<?php

declare(strict_types=1);

namespace App\Consistency;

/**
 * What a read cost: how long it took, how many requests it sent to DynamoDB and the read capacity units they consumed.
 */
final readonly class ReadMeasure
{
    public function __construct(
        public float $milliseconds,
        public int $requests,
        public float $capacityUnits,
    ) {
    }
}
