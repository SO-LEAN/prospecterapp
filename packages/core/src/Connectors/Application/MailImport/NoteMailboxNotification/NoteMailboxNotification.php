<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\MailImport\NoteMailboxNotification;

/**
 * No member sends it: the provider pushes it through the account's topic (ADR 0154).
 */
final readonly class NoteMailboxNotification
{
    public function __construct(
        public string $accountId,
        public string $provider,
        public string $mailbox,
        public string $historyId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
