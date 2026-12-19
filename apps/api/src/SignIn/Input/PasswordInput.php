<?php

declare(strict_types=1);

namespace App\SignIn\Input;

use App\SignIn\UserPool;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class PasswordInput
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(min: UserPool::PASSWORD_MINIMUM_LENGTH, max: 256)]
        public string $password = '',
    ) {
    }
}
