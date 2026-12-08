<?php

declare(strict_types=1);

namespace App\SignIn\Input;

use App\SignIn\UserPool;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The organization signing up, and what its person will sign in with. The core requires the corporate name.
 */
final readonly class SignUpInput
{
    public function __construct(
        #[Assert\Length(max: 255)]
        public ?string $corporateName = null,
        #[Assert\Length(max: 255)]
        public ?string $form = null,
        #[Assert\NotBlank]
        #[Assert\Email]
        #[Assert\Length(max: 255)]
        public string $email = '',
        #[Assert\NotBlank]
        #[Assert\Length(min: UserPool::PASSWORD_MINIMUM_LENGTH, max: 256)]
        public string $password = '',
    ) {
    }
}
