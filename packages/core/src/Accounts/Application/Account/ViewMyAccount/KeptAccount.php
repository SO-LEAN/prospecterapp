<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\ViewMyAccount;

use Prospecter\Core\Accounts\Application\Account\MyAccount;

final class KeptAccount implements ViewMyAccountOutput
{
    public private(set) MyAccount $account;

    public function present(MyAccount $account): void
    {
        $this->account = $account;
    }
}
