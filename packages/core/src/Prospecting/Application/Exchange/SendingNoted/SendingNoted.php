<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\SendingNoted;

final readonly class SendingNoted
{
    public function __construct(
        public string $prospectorId,
        public string $campaignId,
        public string $personId,
        public \DateTimeImmutable $occurredAt,
        public ?string $text,
        public ?string $messageId = null,
        public ?string $linkedInConversation = null,
    ) {
    }
}
