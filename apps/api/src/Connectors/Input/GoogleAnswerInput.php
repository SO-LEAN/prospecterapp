<?php

declare(strict_types=1);

namespace App\Connectors\Input;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class GoogleAnswerInput
{
    public function __construct(
        #[Assert\NotBlank]
        public ?string $code = null,
        #[Assert\NotBlank]
        public ?string $state = null,
    ) {
    }
}
