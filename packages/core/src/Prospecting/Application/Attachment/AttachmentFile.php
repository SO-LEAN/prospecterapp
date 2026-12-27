<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment;

final readonly class AttachmentFile
{
    public function __construct(
        public string $id,
        public string $name,
        public string $file,
    ) {
    }
}
