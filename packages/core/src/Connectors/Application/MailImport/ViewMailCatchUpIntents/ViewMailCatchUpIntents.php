<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\MailImport\ViewMailCatchUpIntents;

final readonly class ViewMailCatchUpIntents
{
    private function __construct(
        public string $readerId,
        public ?string $contactId,
        public ?string $organizationId,
    ) {
    }

    public static function ofContact(string $readerId, string $contactId): self
    {
        return new self($readerId, $contactId, null);
    }

    public static function ofOrganization(string $readerId, string $organizationId): self
    {
        return new self($readerId, null, $organizationId);
    }
}
