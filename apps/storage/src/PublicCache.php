<?php

declare(strict_types=1);

namespace App;

/**
 * It must stop serving a removed file.
 */
interface PublicCache
{
    /**
     * @param list<string> $keys
     */
    public function forget(array $keys): void;
}
