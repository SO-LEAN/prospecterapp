<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Response;

use Prospecter\Core\SharedKernel\Domain\File\File;

final readonly class FileResponse
{
    private function __construct(
        public string $url,
        public string $extension,
        public int $size,
    ) {
    }

    public static function orNone(?File $file): ?self
    {
        return null === $file ? null : new self($file->url, $file->extension, $file->size);
    }
}
