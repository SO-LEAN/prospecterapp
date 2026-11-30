<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments;

use Prospecter\Core\Prospecting\Domain\Model\Establishment;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;

/**
 * An establishment that the directory proposes: its SIRET, its company's name, its address on one line and in its
 * parts (its street, postal code, city and country), its activity (its NAF code), and whether it has closed.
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
        public ?string $country,
    ) {
    }

    public static function of(Establishment $establishment): self
    {
        $address = $establishment->address;

        return new self($establishment->siret->value, $establishment->name, self::lineOf($address), $establishment->activity, $establishment->closed, $address->street, $address->postalCode, $address->city, $address->country);
    }

    /**
     * Its street, postal code and city, without its country's code: nearly every establishment is in France.
     */
    private static function lineOf(Address $address): string
    {
        return (string) new Address($address->street, $address->postalCode, $address->city);
    }
}
