<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity;

final readonly class StageInSheet
{
    /**
     * @param string $stage `discovery`, `qualification`, `proposal`, `clientInterviews` or `negotiation`
     */
    public function __construct(
        public string $stage,
        public \DateTimeImmutable $enteredAt,
    ) {
    }
}
