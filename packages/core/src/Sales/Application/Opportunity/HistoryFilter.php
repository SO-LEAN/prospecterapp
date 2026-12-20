<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity;

/**
 * Which closed opportunities a history keeps.
 */
final readonly class HistoryFilter
{
    /**
     * @param string|null             $outcome    `won` or `lost`, both when null
     * @param \DateTimeImmutable|null $closedFrom the start of the period's first day, on the reader's clock
     * @param \DateTimeImmutable|null $closedTo   the start of the period's last day, on the reader's clock
     */
    public function __construct(
        public ?string $outcome,
        public ?\DateTimeImmutable $closedFrom,
        public ?\DateTimeImmutable $closedTo,
    ) {
    }
}
