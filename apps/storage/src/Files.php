<?php

declare(strict_types=1);

namespace App;

use Symfony\Component\HttpFoundation\File\File;

final readonly class Files
{
    public function __construct(private Bucket $bucket, private PublicCache $publicCache, private string $publicUrl)
    {
    }

    public function store(File $upload): string
    {
        $name = bin2hex(random_bytes(16));
        $key = sprintf('%s/%s/%s.%s', date('Y/m'), $name, $name, $upload->guessExtension() ?? $upload->getExtension());
        $this->bucket->put($key, new StoredFile($upload->getContent(), $upload->getMimeType() ?? 'application/octet-stream'));

        return sprintf('%s/%s', $this->publicUrl, $key);
    }

    public function remove(string $key): void
    {
        $keys = [$key, ...array_map(static fn (ImageSize $size): string => $size->pathOf($key), ImageSize::cases())];
        $this->bucket->delete($keys);
        $this->publicCache->forget($keys);
    }
}
