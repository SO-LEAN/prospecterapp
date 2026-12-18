<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Policy;

use Prospecter\Core\Accounts\Contract\Event\MemberRemoved;
use Prospecter\Core\Connectors\Application\Connection\DisconnectTheRemovedMember\DisconnectTheRemovedMember;
use Prospecter\Core\Connectors\Application\Port\MyConnectionsRetriever;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * When an administrator removes a member, each of the member's connections is cut, and its access revoked at the
 * provider (ADR 0075), one command per connection (ADR 0243). A member without a connection leaves nothing to do.
 */
final readonly class DisconnectRemovedMemberPolicy implements Policy
{
    public function __construct(private MyConnectionsRetriever $connections)
    {
    }

    /**
     * @return array<string, DisconnectTheRemovedMember> by provider
     */
    public function __invoke(MemberRemoved $event): array
    {
        $commands = [];

        foreach ($this->connections->of(new MemberId($event->memberId), $event->occurredAt) as $connection) {
            $commands[$connection->provider] = new DisconnectTheRemovedMember($event->memberId, $connection->provider, $event->occurredAt);
        }

        return $commands;
    }
}
