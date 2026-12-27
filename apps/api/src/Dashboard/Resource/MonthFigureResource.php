<?php

declare(strict_types=1);

namespace App\Dashboard\Resource;

final readonly class MonthFigureResource
{
    public function __construct(
        public string $month,
        public int $exchanges,
    ) {
    }
}
