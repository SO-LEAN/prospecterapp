<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Duplicate\LiftSuspicionInReturn;

final readonly class LiftSuspicionInReturn
{
    public function __construct(
        public string $memberId,
        public string $organizationId,
        public string $duplicateId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
