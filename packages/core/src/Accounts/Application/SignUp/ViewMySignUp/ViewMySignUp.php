<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ViewMySignUp;

final readonly class ViewMySignUp
{
    public function __construct(
        public string $signUpId,
    ) {
    }
}
