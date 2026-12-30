<?php

declare(strict_types=1);

namespace App\Me\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class LanguageInput
{
    public function __construct(
        #[Assert\NotNull]
        #[OA\Property(description: 'The code of the language I use Prospecter in: fr or en', example: 'en')]
        public ?string $language = null,
    ) {
    }
}
