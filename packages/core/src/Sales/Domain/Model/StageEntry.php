<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

/**
 * A stage an opportunity entered, and when. The opportunity keeps them all, so that its timeline can be read again.
 */
final readonly class StageEntry
{
    public function __construct(
        public OpportunityStage $stage,
        public \DateTimeImmutable $enteredAt,
    ) {
    }
}
