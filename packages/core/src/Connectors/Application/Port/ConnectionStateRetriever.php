<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Port;

use Prospecter\Core\Connectors\Application\Connection\MemberConnectionStates;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the state of members' connections at a provider, without restoring them (ADR 0088).
 */
interface ConnectionStateRetriever
{
    /**
     * @param list<MemberId> $members
     */
    public function ofMembers(array $members, Provider $provider): MemberConnectionStates;
}
