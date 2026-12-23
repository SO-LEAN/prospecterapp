<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ViewExchange;

final readonly class AttachmentDetail
{
    /**
     * @param int $size in bytes
     */
    public function __construct(
        public string $id,
        public string $name,
        public int $size,
        public string $mediaType,
        public bool $toRedact,
    ) {
    }
}
