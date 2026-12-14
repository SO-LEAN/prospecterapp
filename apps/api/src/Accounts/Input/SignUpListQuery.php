<?php

declare(strict_types=1);

namespace App\Accounts\Input;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SignUpListQuery
{
    public function __construct(
        #[Assert\Choice(choices: ['toValidate', 'refused'])]
        public string $list = 'toValidate',
        #[Assert\Length(max: 200)]
        public ?string $after = null,
    ) {
    }
}
