<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Duplicate\SuspectDuplicateInReturn;

final readonly class SuspectDuplicateInReturn
{
    public function __construct(
        public string $memberId,
        public string $contactId,
        public string $duplicateId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
