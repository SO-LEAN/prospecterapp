<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Company\Siret;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;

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
