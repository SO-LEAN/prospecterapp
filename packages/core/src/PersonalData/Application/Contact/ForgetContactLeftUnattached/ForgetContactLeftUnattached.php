<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\ForgetContactLeftUnattached;

final readonly class ForgetContactLeftUnattached
{
    public function __construct(
        public string $holderId,
        public string $contactId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
