<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\FindEstablishments;

use Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments\FoundEstablishment;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface FindEstablishmentsOutput extends OutputPort
{
    /**
     * @param list<FoundEstablishment> $establishments in the directory's order, the closest names first
     */
    public function present(array $establishments): void;
}
