<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\AttachCollectedContact;

final readonly class AttachCollectedContact
{
    public function __construct(
        public string $memberId,
        public string $contactId,
        public string $organizationId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
