<?php

declare(strict_types=1);

namespace App\Shared\Mcp;

/**
 * ADR 0163, `tests/Architecture/EveryEndpointHasItsToolTest`.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Adapts
{
    public function __construct(public string $route)
    {
    }
}
