<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment;

/**
 * A file attached to an exchange: its id, its name as it was sent, and the storage's private file that holds it.
 */
final readonly class AttachmentFile
{
    public function __construct(
        public string $id,
        public string $name,
        public string $file,
    ) {
    }
}
