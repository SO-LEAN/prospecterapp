<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Client\ViewMyAccountClients;

use Prospecter\Core\Connectors\Application\AccountClient;

final class KeptAccountClients implements ViewMyAccountClientsOutput
{
    /** @var list<AccountClient> */
    public private(set) array $clients = [];

    public function present(array $clients): void
    {
        $this->clients = $clients;
    }
}
