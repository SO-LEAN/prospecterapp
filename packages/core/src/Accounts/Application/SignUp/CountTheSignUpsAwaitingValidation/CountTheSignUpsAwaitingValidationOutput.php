<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\CountTheSignUpsAwaitingValidation;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface CountTheSignUpsAwaitingValidationOutput extends OutputPort
{
    public function present(int $count): void;
}
