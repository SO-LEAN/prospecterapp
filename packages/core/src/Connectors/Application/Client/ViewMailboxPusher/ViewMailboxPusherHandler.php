<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Client\ViewMailboxPusher;

use Prospecter\Core\Connectors\Application\AccountClient;
use Prospecter\Core\Connectors\Application\Port\AccountClientsRetriever;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class ViewMailboxPusherHandler implements QueryHandler
{
    public function __construct(private AccountClientsRetriever $clients)
    {
    }

    public function __invoke(ViewMailboxPusher $query, ViewMailboxPusherOutput $output): void
    {
        $provider = Provider::from($query->provider)->value;
        $client = array_find($this->clients->of(new AccountId($query->accountId)), static fn (AccountClient $client): bool => $provider === $client->provider);

        $output->present($client?->mailboxPushAccount);
    }
}
