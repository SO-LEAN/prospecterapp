<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\HandOverContactToAttach;

final readonly class HandOverContactToAttach
{
    public function __construct(
        public string $contactId,
        public string $formerHolderId,
        public string $holderId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
