<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunityHistory;

/**
 * The member's closed opportunities, the last closed first, by slices.
 */
final readonly class ConsultOpportunityHistory
{
    /**
     * @param string|null             $outcome    `won` or `lost`, both when null
     * @param \DateTimeImmutable|null $closedFrom the start of the period's first day, on the reader's clock
     * @param \DateTimeImmutable|null $closedTo   the start of the period's last day, on the reader's clock
     * @param string|null             $after      the last opportunity the member has read
     */
    public function __construct(
        public string $memberId,
        public ?string $outcome = null,
        public ?\DateTimeImmutable $closedFrom = null,
        public ?\DateTimeImmutable $closedTo = null,
        public ?string $after = null,
    ) {
    }
}
