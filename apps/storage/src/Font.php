<?php

declare(strict_types=1);

namespace App;

/**
 * A TrueType font at a size in pixels, with the spacing added after each letter, in pixels too.
 */
final readonly class Font
{
    public function __construct(public string $file, public float $size, public float $spacing = 0.0)
    {
    }
}
