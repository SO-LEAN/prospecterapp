<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Contract\Event;

/**
 * Integration event (ADR 0046, 0154). It carries no address. The provider's id for the message opens it in the
 * member's mailbox (ADR 0174). The attachments travel apart, as uploads to the private storage (ADR 0182).
 */
final readonly class EmailExchanged
{
    /**
     * @param list<array{upload: string, name: string, size: int}> $attachments        the attachments' uploads for this correspondent
     * @param list<array{name: string, size: int}>                 $attachmentsLeftOut the attachments left out of the import
     */
    public function __construct(
        public string $accountId,
        public string $memberId,
        public string $provider,
        public string $emailId,
        public string $direction,
        public ?string $contactId,
        public ?string $organizationId,
        public string $subject,
        public string $text,
        public \DateTimeImmutable $exchangedAt,
        public \DateTimeImmutable $occurredAt,
        public ?string $providerMessageId = null,
        public array $attachments = [],
        public array $attachmentsLeftOut = [],
    ) {
    }
}
