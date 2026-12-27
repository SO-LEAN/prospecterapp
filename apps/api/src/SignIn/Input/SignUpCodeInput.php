<?php

declare(strict_types=1);

namespace App\SignIn\Input;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SignUpCodeInput
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 16)]
        public string $code = '',
    ) {
    }
}
