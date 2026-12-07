<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Company\Siret;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;

/**
 * An establishment as the public company directory lists it: its SIRET, its company's name, its address, its activity
 * (its NAF code), whether it closed, its municipality's INSEE code, and its company's legal category (INSEE's code).
 */
final readonly class Establishment
{
    public function __construct(
        public Siret $siret,
        public string $name,
        public Address $address,
        public ?string $activity,
        public bool $closed,
        public ?string $municipalityCode,
        public ?string $legalCategory = null,
    ) {
    }
}
