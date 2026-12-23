<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment\DownloadAttachment;

final class KeptDownload implements DownloadAttachmentOutput
{
    public private(set) AttachmentDownloadResponse $download;

    public function present(AttachmentDownloadResponse $download): void
    {
        $this->download = $download;
    }
}
