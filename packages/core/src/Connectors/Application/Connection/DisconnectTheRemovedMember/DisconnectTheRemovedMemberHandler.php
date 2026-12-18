<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection\DisconnectTheRemovedMember;

use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\Connectors\Domain\Port\ProviderAccess;
use Prospecter\Core\Connectors\Domain\Port\ProviderMailbox;
use Prospecter\Core\Connectors\Domain\Repository\ConnectionRepository;
use Prospecter\Core\Connectors\Domain\Repository\ProviderClientRepository;
use Prospecter\Core\Connectors\Domain\Service\Members;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The reaction may run again: a connection the member no longer has is left alone.
 */
final readonly class DisconnectTheRemovedMemberHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private ConnectionRepository $connections,
        private ProviderAccess $providerAccess,
        private ProviderClientRepository $clients,
        private ProviderMailbox $mailbox,
        private Members $members,
        private Events $events,
    ) {
    }

    public function __invoke(DisconnectTheRemovedMember $command): void
    {
        $member = new MemberId($command->memberId);
        $provider = Provider::from($command->provider);
        $connection = $this->connections->find($member, $provider);

        if (null === $connection) {
            return;
        }

        $connection->stopMailImport($this->clients->find($this->members->get($member)->accountId, $provider)?->credentials(), $this->mailbox, $command->executedAt);
        $connection->disconnect($this->providerAccess, $command->executedAt);
        $this->connections->remove($connection);
        $this->publishWhatHappenedTo($connection);
    }
}
