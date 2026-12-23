<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewPipeline;

final readonly class ViewPipeline
{
    /**
     * @param \DateTimeImmutable $at    on the reader's clock
     * @param string|null        $after the last opportunity of a stage the member has read
     */
    public function __construct(
        public string $memberId,
        public \DateTimeImmutable $at,
        public ?string $after = null,
    ) {
    }
}
