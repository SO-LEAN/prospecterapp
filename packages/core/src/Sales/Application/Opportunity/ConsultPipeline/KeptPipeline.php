<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline;

final class KeptPipeline implements ConsultPipelineOutput
{
    public private(set) ?Pipeline $pipeline = null;

    public function present(Pipeline $pipeline): void
    {
        $this->pipeline = $pipeline;
    }
}
