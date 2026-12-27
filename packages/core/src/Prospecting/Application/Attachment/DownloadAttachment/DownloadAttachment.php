<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment\DownloadAttachment;

final readonly class DownloadAttachment
{
    public function __construct(
        public string $prospectorId,
        public string $exchangeId,
        public string $id,
    ) {
    }
}
