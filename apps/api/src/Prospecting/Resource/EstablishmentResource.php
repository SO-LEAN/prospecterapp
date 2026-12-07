<?php

declare(strict_types=1);

namespace App\Prospecting\Resource;

use OpenApi\Attributes as OA;
use Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments\FoundEstablishment;

/**
 * An establishment from the company directory that an organization may be. Its address comes on one line, to show,
 * and in its parts, to fill a form.
 */
final readonly class EstablishmentResource
{
    public function __construct(
        #[OA\Property(example: '55210055400013')]
        public string $siret,
        #[OA\Property(description: 'Its company\'s name', example: 'ACME')]
        public string $name,
        #[OA\Property(description: 'Its address on one line', example: '17 RUE DOCTEUR BOUCHUT 69003 LYON')]
        public string $address,
        #[OA\Property(description: 'Its NAF code', example: '62.02A')]
        public ?string $activity,
        public bool $closed,
        #[OA\Property(description: 'Its street: what its address holds before its postal code', example: '17 RUE DOCTEUR BOUCHUT')]
        public ?string $street,
        #[OA\Property(example: '69003')]
        public ?string $postalCode,
        #[OA\Property(example: 'LYON')]
        public ?string $city,
        #[OA\Property(description: 'Its country\'s ISO 3166-1 code: FR, unless the establishment is a head office that the directory places abroad. Null when no country has the name the directory gives.', example: 'FR')]
        public ?string $country,
    ) {
    }

    public static function of(FoundEstablishment $establishment): self
    {
        return new self($establishment->siret, $establishment->name, $establishment->address, $establishment->activity, $establishment->closed, $establishment->street, $establishment->postalCode, $establishment->city, $establishment->country);
    }
}
