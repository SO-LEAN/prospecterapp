<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\CountTheSignUpsAwaitingValidation;

/**
 * Keeps the answer unchanged for a client that reads it instead of displaying it (ADR 0085).
 */
final class KeptSignUpCount implements CountTheSignUpsAwaitingValidationOutput
{
    public private(set) int $count;

    public function present(int $count): void
    {
        $this->count = $count;
    }
}
