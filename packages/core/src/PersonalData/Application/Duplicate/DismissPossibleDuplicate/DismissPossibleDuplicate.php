<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Duplicate\DismissPossibleDuplicate;

final readonly class DismissPossibleDuplicate
{
    public function __construct(
        public string $readerId,
        public string $id,
        public string $duplicateId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
