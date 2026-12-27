<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownUpload;

interface PrivateStorage
{
    /**
     * @throws UnknownUpload
     */
    public function uploaded(string $upload): Upload;

    /**
     * @throws UnknownUpload
     */
    public function keep(string $upload): void;

    public function remove(string $file): void;

    public function downloadLinkOf(string $file, string $name): string;
}
