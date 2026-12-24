<?php

declare(strict_types=1);

namespace App\SignIn\Input;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class EmailCodeInput
{
    public function __construct(
        #[Assert\NotBlank]
        public string $code = '',
    ) {
    }
}
