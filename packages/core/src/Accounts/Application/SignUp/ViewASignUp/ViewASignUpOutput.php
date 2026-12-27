<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ViewASignUp;

use Prospecter\Core\Accounts\Application\SignUp\ListedSignUp;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewASignUpOutput extends OutputPort
{
    public function present(ListedSignUp $signUp): void;
}
