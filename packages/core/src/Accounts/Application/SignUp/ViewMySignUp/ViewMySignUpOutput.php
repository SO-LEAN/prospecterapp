<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ViewMySignUp;

use Prospecter\Core\Accounts\Application\SignUp\MySignUp;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewMySignUpOutput extends OutputPort
{
    public function present(MySignUp $signUp): void;
}
