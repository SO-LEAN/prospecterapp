<?php

declare(strict_types=1);

namespace App\Connectors\Input;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class GoogleClientInput
{
    public function __construct(
        #[Assert\NotBlank]
        public ?string $clientId = null,
        #[Assert\NotBlank]
        #[\SensitiveParameter]
        public ?string $clientSecret = null,
    ) {
    }
}
