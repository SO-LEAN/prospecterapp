<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection;

use Prospecter\Core\Connectors\Application\AccountClient;

/**
 * My connections, and the providers offered to me: the ones that a client of my account serves.
 */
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
