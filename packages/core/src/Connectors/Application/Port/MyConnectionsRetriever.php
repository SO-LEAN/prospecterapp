<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Port;

use Prospecter\Core\Connectors\Application\Connection\MyConnection;
use Prospecter\Core\Connectors\Application\Connection\MyConnections;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads a member's connections without restoring them (ADR 0088), in their providers' order. Each connection counts
 * the entries of its exchanges from a given moment on, synced and failed (ADR 0133).
 */
interface MyConnectionsRetriever
{
    /**
     * @return list<MyConnection>
     */
    public function of(MemberId $me, \DateTimeImmutable $from): array;

    /**
     * My connections, with the providers that my account's clients offer me.
     */
    public function mine(MemberId $me, AccountId $myAccount, \DateTimeImmutable $from): MyConnections;
}
