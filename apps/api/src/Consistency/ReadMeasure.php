<?php

declare(strict_types=1);

namespace App\Consistency;

final readonly class ReadMeasure
{
    public function __construct(
        public float $milliseconds,
        public int $requests,
        public float $capacityUnits,
    ) {
    }
}
