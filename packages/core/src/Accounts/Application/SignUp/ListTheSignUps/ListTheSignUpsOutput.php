<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ListTheSignUps;

use Prospecter\Core\Accounts\Application\SignUp\SignUpPage;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ListTheSignUpsOutput extends OutputPort
{
    public function present(SignUpPage $page): void;
}
