<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact;

final readonly class ContactWaitingToAttach
{
    public function __construct(
        public string $holderId,
        public \DateTimeImmutable $recordedAt,
    ) {
    }
}
