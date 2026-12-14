<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ViewASignUp;

use Prospecter\Core\Accounts\Application\SignUp\ListedSignUp;

/**
 * Keeps the answer unchanged for a client that reads it instead of displaying it (ADR 0085).
 */
final class KeptListedSignUp implements ViewASignUpOutput
{
    public private(set) ListedSignUp $signUp;

    public function present(ListedSignUp $signUp): void
    {
        $this->signUp = $signUp;
    }
}
