<?php

declare(strict_types=1);

namespace Tests\PHPStan\EventStorming;

use PHPUnit\Framework\TestCase;
use Prospecter\PHPStan\EventStorming\SharedReadModelLabels;

final class SharedReadModelLabelsTest extends TestCase
{
    public function testTheRefusalNamesEveryGroupOfQueries(): void
    {
        self::assertSame(
            "These queries give their views the same label:\nShop: ViewCart, ViewTill\nTill: ViewHistory, ViewTimeline",
            SharedReadModelLabels::named(['Shop: ViewCart, ViewTill', 'Till: ViewHistory, ViewTimeline'])->getMessage(),
        );
    }
}
