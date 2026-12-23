<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Policy;

use Prospecter\Core\Accounts\Contract\Event\MemberRemoved;
use Prospecter\Core\Connectors\Application\Connection\DisconnectTheRemovedMember\DisconnectTheRemovedMember;
use Prospecter\Core\Connectors\Application\Port\MyConnectionsRetriever;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * One command per connection, so that each command changes one connection (ADR 0243).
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
