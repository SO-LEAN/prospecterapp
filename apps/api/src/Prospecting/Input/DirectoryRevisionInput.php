<?php

declare(strict_types=1);

namespace App\Prospecting\Input;

use App\Shared\Input\AddressInput;
use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The fields chosen in the company directory, with the values it gave. A field left out is kept as it is.
 */
final readonly class DirectoryRevisionInput
{
    public function __construct(
        #[Assert\Length(max: 150)]
        public ?string $corporateName = null,
        #[Assert\Length(max: 50)]
        public ?string $form = null,
        #[Assert\Length(max: 20)]
        public ?string $siret = null,
        #[OA\Property(description: 'Replaces the whole address')]
        #[Assert\Valid]
        public ?AddressInput $address = null,
    ) {
    }
}
