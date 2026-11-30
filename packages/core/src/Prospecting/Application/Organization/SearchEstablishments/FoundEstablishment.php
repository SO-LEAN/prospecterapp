<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments;

use Prospecter\Core\Prospecting\Domain\Model\Establishment;

/**
 * An establishment that the directory proposes: its SIRET, its company's name, its address on one line and in its
 * parts, its activity (its NAF code), and whether it has closed.
 */
final readonly class FoundEstablishment
{
    public function __construct(
        public string $siret,
        public string $name,
        public string $address,
        public ?string $activity,
        public bool $closed,
        public ?string $street,
        public ?string $postalCode,
        public ?string $city,
    ) {
    }

    public static function of(Establishment $establishment): self
    {
        $address = $establishment->address;

        return new self($establishment->siret->value, $establishment->name, (string) $address, $establishment->activity, $establishment->closed, $address->street, $address->postalCode, $address->city);
    }
}
