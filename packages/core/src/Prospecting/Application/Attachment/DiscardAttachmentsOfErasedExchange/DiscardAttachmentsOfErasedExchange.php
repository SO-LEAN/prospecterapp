<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment\DiscardAttachmentsOfErasedExchange;

final readonly class DiscardAttachmentsOfErasedExchange
{
    /**
     * @param list<string> $files
     */
    public function __construct(
        public array $files,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
