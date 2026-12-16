<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\ListTheAccounts;

use Prospecter\Core\Accounts\Application\Account\AccountPage;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ListTheAccountsOutput extends OutputPort
{
    public function present(AccountPage $page): void;
}
