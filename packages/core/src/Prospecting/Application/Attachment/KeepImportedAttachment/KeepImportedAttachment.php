<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment\KeepImportedAttachment;

final readonly class KeepImportedAttachment
{
    public function __construct(
        public string $upload,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
