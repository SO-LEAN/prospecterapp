<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ConsultMySignUp;

final readonly class ConsultMySignUp
{
    public function __construct(
        public string $signUpId,
    ) {
    }
}
