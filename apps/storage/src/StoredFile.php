<?php

declare(strict_types=1);

namespace App;

final readonly class StoredFile
{
    public function __construct(public string $contents, public string $contentType)
    {
    }
}
