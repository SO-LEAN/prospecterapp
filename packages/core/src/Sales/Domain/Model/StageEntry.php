<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

final readonly class StageEntry
{
    public function __construct(
        public OpportunityStage $stage,
        public \DateTimeImmutable $enteredAt,
    ) {
    }
}
