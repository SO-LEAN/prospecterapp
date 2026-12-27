<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\RecordProspectingStatus;

final readonly class RecordProspectingStatus
{
    /**
     * @param string $holderKind a value of `HolderKind`
     */
    public function __construct(
        public string $accountId,
        public string $holderKind,
        public string $holderId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
