<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection;

use Prospecter\Core\Connectors\Application\AccountClient;

final readonly class MyConnections
{
    /**
     * @param list<MyConnection>  $connections
     * @param list<AccountClient> $offered     the providers that I may connect to, each with my account's client there
     */
    public function __construct(
        public array $connections,
        public array $offered,
    ) {
    }
}
