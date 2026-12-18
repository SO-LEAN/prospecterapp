<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\MailImport\CatchUpMailHistory;

/**
 * I reimport the e-mails that my mailbox already exchanged with a contact, or with an organization itself. My e-mail
 * import imports them as it imports any e-mail, asynchronously.
 */
final readonly class CatchUpMailHistory
{
    private function __construct(
        public string $memberId,
        public ?string $contactId,
        public ?string $organizationId,
        public string $period,
        public \DateTimeImmutable $executedAt,
    ) {
    }

    public static function ofContact(string $memberId, string $contactId, string $period, \DateTimeImmutable $executedAt): self
    {
        return new self(memberId: $memberId, contactId: $contactId, organizationId: null, period: $period, executedAt: $executedAt);
    }

    public static function ofOrganization(string $memberId, string $organizationId, string $period, \DateTimeImmutable $executedAt): self
    {
        return new self(memberId: $memberId, contactId: null, organizationId: $organizationId, period: $period, executedAt: $executedAt);
    }
}
