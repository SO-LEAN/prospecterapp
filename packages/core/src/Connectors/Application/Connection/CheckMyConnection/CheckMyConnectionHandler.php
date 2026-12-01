<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection\CheckMyConnection;

use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\Connectors\Domain\Port\ProviderAccess;
use Prospecter\Core\Connectors\Domain\Repository\ConnectionRepository;
use Prospecter\Core\Connectors\Domain\Repository\ProviderClientRepository;
use Prospecter\Core\Connectors\Domain\Service\Members;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Nothing can be asked of a provider when the account has no client there. Then the connection stays as it was last
 * seen. Without a connection at the provider, there is nothing to check.
 */
final readonly class CheckMyConnectionHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private ConnectionRepository $connections,
        private ProviderClientRepository $clients,
        private ProviderAccess $providerAccess,
        private Members $members,
        private Events $events,
    ) {
    }

    public function __invoke(CheckMyConnection $command): void
    {
        $me = new MemberId($command->memberId);
        $provider = Provider::from($command->provider);
        $connection = $this->connections->find($me, $provider);
        $client = $this->clients->find($this->members->get($me)->accountId, $provider);
        if (null === $connection || null === $client) {
            return;
        }

        $connection->check($client->credentials(), $this->providerAccess, $command->executedAt);
        $this->connections->save($connection);
        $this->publishWhatHappenedTo($connection);
    }
}
