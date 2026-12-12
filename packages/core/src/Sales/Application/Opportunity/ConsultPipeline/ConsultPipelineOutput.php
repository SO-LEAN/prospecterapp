<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultPipelineOutput extends OutputPort
{
    public function present(Pipeline $pipeline): void;
}
