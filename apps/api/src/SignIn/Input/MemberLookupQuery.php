<?php

declare(strict_types=1);

namespace App\SignIn\Input;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class MemberLookupQuery
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Email]
        #[Assert\Length(max: 255)]
        public string $loginEmail = '',
    ) {
    }
}
