<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\CountTheSignUpsAwaitingValidation;

final class KeptSignUpCount implements CountTheSignUpsAwaitingValidationOutput
{
    public private(set) int $count;

    public function present(int $count): void
    {
        $this->count = $count;
    }
}
