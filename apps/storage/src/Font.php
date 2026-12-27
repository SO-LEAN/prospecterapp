<?php

declare(strict_types=1);

namespace App;

/**
 * The size and the spacing after each letter are in pixels.
 */
final readonly class Font
{
    public function __construct(public string $file, public float $size, public float $spacing = 0.0)
    {
    }
}
