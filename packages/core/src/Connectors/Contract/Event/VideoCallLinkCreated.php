<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Contract\Event;

final readonly class VideoCallLinkCreated
{
    public function __construct(
        public string $accountId,
        public string $memberId,
        public string $exchangeId,
        public string $link,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
