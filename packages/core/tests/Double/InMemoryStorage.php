<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\SharedKernel\Application\Port\Storage;

/**
 * Keeps the stored files by URL, in memory. Like the API's adapter, which sends a copy of the file to the storage app,
 * it leaves the uploaded file where it is.
 */
final class InMemoryStorage implements Storage
{
    public const string BASE_URL = 'https://storage.test/';

    /** @var array<string, string> URL => original file name */
    private array $files = [];

    public function add(\SplFileInfo $file): string
    {
        $url = self::BASE_URL.$file->getFilename();
        $this->files[$url] = $file->getFilename();

        return $url;
    }

    public function remove(string $url): void
    {
        unset($this->files[$url]);
    }

    public function has(string $url): bool
    {
        return isset($this->files[$url]);
    }

    public static function urlOf(string $fileName): string
    {
        return self::BASE_URL.$fileName;
    }
}
