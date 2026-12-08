<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ConsultMySignUp;

use Prospecter\Core\Accounts\Application\SignUp\MySignUp;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultMySignUpOutput extends OutputPort
{
    public function present(MySignUp $signUp): void;
}
