<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewPipeline;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewPipelineOutput extends OutputPort
{
    public function present(Pipeline $pipeline): void;
}
