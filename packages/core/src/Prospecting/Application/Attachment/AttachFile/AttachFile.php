<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment\AttachFile;

final readonly class AttachFile
{
    public function __construct(
        public string $prospectorId,
        public string $exchangeId,
        public string $id,
        public string $upload,
        public string $name,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
