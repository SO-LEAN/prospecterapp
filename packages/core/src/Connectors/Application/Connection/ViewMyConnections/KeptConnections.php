<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection\ViewMyConnections;

use Prospecter\Core\Connectors\Application\Connection\MyConnections;

final class KeptConnections implements ViewMyConnectionsOutput
{
    public private(set) ?MyConnections $mine = null;

    public function present(MyConnections $mine): void
    {
        $this->mine = $mine;
    }
}
