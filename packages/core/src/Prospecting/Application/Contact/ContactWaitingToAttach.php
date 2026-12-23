<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact;

/**
 * A person who waits for a member of the account to attach them (ADR 0146): who holds them, and since when the account
 * knows them.
 */
final readonly class ContactWaitingToAttach
{
    public function __construct(
        public string $holderId,
        public \DateTimeImmutable $recordedAt,
    ) {
    }
}
