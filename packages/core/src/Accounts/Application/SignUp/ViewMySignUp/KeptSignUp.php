<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ViewMySignUp;

use Prospecter\Core\Accounts\Application\SignUp\MySignUp;

final class KeptSignUp implements ViewMySignUpOutput
{
    public private(set) MySignUp $signUp;

    public function present(MySignUp $signUp): void
    {
        $this->signUp = $signUp;
    }
}
