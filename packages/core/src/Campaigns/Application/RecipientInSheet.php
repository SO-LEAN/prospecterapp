<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application;

final readonly class RecipientInSheet
{
    /**
     * @param string $status `pending`, `processed`, `dismissed` or `erased`
     */
    public function __construct(
        public string $status,
        public bool $pending,
        public bool $missed,
        public ?string $reason,
        public ?string $exchangeId = null,
        public bool $erased = false,
        public ?\DateTimeImmutable $processedAt = null,
    ) {
    }
}
