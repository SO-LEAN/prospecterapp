<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ViewMySignUp;

use Prospecter\Core\Accounts\Application\SignUp\MySignUp;

/**
 * Keeps the answer unchanged for a client that reads it instead of displaying it (ADR 0085).
 */
final class KeptSignUp implements ViewMySignUpOutput
{
    public private(set) MySignUp $signUp;

    public function present(MySignUp $signUp): void
    {
        $this->signUp = $signUp;
    }
}
