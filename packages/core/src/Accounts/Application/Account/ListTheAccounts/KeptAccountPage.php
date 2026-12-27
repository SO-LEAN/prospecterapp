<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\ListTheAccounts;

use Prospecter\Core\Accounts\Application\Account\AccountPage;

final class KeptAccountPage implements ListTheAccountsOutput
{
    public private(set) AccountPage $page;

    public function present(AccountPage $page): void
    {
        $this->page = $page;
    }
}
