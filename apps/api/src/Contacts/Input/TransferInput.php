<?php

declare(strict_types=1);

namespace App\Contacts\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class TransferInput
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        #[OA\Property(description: 'The id of the account\'s member who holds the contact from then on, among my team\'s members')]
        public ?string $colleagueId = null,
    ) {
    }
}
