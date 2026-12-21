<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Client\ViewMailboxPusher;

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
        $client = $this->clients->at(new AccountId($query->accountId), Provider::from($query->provider));

        $output->present($client?->mailboxPushAccount);
    }
}
