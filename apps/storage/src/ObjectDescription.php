<?php

declare(strict_types=1);

namespace App;

final readonly class ObjectDescription
{
    public function __construct(public int $size, public string $mediaType)
    {
    }
}
