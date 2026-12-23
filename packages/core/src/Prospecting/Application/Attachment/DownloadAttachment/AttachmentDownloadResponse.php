<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment\DownloadAttachment;

final readonly class AttachmentDownloadResponse
{
    public function __construct(
        public string $name,
        public string $url,
    ) {
    }
}
