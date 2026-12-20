<?php

declare(strict_types=1);

namespace App\Me\Input;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class TwoFactorRequirementInput
{
    public function __construct(
        #[Assert\NotNull]
        public ?bool $required = null,
    ) {
    }
}
