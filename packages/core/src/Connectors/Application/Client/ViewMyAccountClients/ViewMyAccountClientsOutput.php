<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Client\ViewMyAccountClients;

use Prospecter\Core\Connectors\Application\AccountClient;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewMyAccountClientsOutput extends OutputPort
{
    /**
     * @param list<AccountClient> $clients
     */
    public function present(array $clients): void;
}
