<?php

declare(strict_types=1);

namespace App\SignIn\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * The code Cognito emailed to the new email a member asked to sign in with.
 */
final readonly class EmailCodeInput
{
    public function __construct(
        #[Assert\NotBlank]
        public string $code = '',
    ) {
    }
}
