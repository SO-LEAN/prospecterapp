<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection\ViewMyConnections;

use Prospecter\Core\Connectors\Application\Connection\MyConnections;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewMyConnectionsOutput extends OutputPort
{
    public function present(MyConnections $mine): void;
}
