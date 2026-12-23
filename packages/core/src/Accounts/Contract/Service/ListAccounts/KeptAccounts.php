<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ListAccounts;

final class KeptAccounts implements ListAccountsOutput
{
    /**
     * @var list<string>
     */
    public private(set) array $accountIds = [];
    public private(set) ?string $next = null;

    /**
     * @param list<string> $accountIds
     */
    public function present(array $accountIds, ?string $next): void
    {
        $this->accountIds = $accountIds;
        $this->next = $next;
    }
}
