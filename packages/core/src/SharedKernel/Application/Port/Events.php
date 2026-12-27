<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Port;

interface Events
{
    public function publish(object ...$events): void;
}
