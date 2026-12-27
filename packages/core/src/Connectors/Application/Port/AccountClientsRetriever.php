<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Port;

use Prospecter\Core\Connectors\Application\AccountClient;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface AccountClientsRetriever
{
    /**
     * @return list<AccountClient>
     */
    public function of(AccountId $account): array;

    /**
     * Returns null while the account has no client at the provider.
     */
    public function at(AccountId $account, Provider $provider): ?AccountClient;
}
