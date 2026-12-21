<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection;

/**
 * The state of the connection each member asked has at a provider, in the order asked. A member without a connection
 * is absent.
 */
final readonly class MemberConnectionStates
{
    /**
     * @param list<MemberConnectionState> $members
     */
    public function __construct(public array $members)
    {
    }
}
