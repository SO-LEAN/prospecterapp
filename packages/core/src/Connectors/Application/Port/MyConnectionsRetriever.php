<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Port;

use Prospecter\Core\Connectors\Application\Connection\MyConnection;
use Prospecter\Core\Connectors\Application\Connection\MyConnections;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The connections come in their providers' order.
 */
interface MyConnectionsRetriever
{
    /**
     * @return list<MyConnection>
     */
    public function of(MemberId $me, \DateTimeImmutable $from): array;

    public function mine(MemberId $me, AccountId $myAccount, \DateTimeImmutable $from): MyConnections;
}
