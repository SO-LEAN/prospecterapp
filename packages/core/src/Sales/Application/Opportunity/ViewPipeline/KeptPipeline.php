<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewPipeline;

final class KeptPipeline implements ViewPipelineOutput
{
    public private(set) ?Pipeline $pipeline = null;

    public function present(Pipeline $pipeline): void
    {
        $this->pipeline = $pipeline;
    }
}
