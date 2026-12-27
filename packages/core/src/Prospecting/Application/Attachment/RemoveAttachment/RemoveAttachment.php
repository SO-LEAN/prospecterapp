<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment\RemoveAttachment;

final readonly class RemoveAttachment
{
    public function __construct(
        public string $prospectorId,
        public string $exchangeId,
        public string $id,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
