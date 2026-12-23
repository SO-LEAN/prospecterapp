<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment\DiscardRemovedAttachment;

final readonly class DiscardRemovedAttachment
{
    public function __construct(
        public string $file,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
