<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewWhatIsToProcess;

final class KeptWhatIsToProcess implements ViewWhatIsToProcessOutput
{
    public private(set) WhatIsToProcess $toProcess;

    public function present(WhatIsToProcess $toProcess): void
    {
        $this->toProcess = $toProcess;
    }
}
