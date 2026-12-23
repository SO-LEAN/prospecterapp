<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Port;

use Prospecter\Core\Prospecting\Domain\Model\Establishment;
use Prospecter\Core\SharedKernel\Domain\Company\Siret;

interface EstablishmentDirectory
{
    /**
     * @return list<Establishment> the closest first, as the directory judges it
     *
     * @throws \RuntimeException when the directory does not answer
     */
    public function named(string $name): array;

    /**
     * @param string $municipalityCode an INSEE code
     *
     * @return list<Establishment> the closest first, as the directory judges it
     *
     * @throws \RuntimeException when the directory does not answer
     */
    public function namedIn(string $name, string $municipalityCode): array;

    /**
     * @throws \RuntimeException when the directory does not answer
     */
    public function withSiret(Siret $siret): ?Establishment;
}
