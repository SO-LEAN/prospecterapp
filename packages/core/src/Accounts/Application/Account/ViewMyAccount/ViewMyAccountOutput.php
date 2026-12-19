<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\ViewMyAccount;

use Prospecter\Core\Accounts\Application\Account\MyAccount;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewMyAccountOutput extends OutputPort
{
    public function present(MyAccount $account): void;
}
