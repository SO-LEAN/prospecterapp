<?php

declare(strict_types=1);

namespace App\Prospecting\Input;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class OrganizationsToLocateQuery
{
    public function __construct(
        #[Assert\Length(max: 200)]
        public ?string $after = null,
    ) {
    }
}
