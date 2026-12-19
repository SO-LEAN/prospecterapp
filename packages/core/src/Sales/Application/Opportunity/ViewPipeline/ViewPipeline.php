<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewPipeline;

/**
 * The member's open opportunities, stage by stage. The stage that holds an opportunity continues its slice after it when
 * the member asks for what follows it.
 */
final readonly class ViewPipeline
{
    /**
     * @param \DateTimeImmutable $at    the reading's moment, on the reader's clock: it counts the days in a stage
     * @param string|null        $after the last opportunity of a stage the member has read
     */
    public function __construct(
        public string $memberId,
        public \DateTimeImmutable $at,
        public ?string $after = null,
    ) {
    }
}
