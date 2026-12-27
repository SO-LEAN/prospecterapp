<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Identification\IdentifyPersons;

use Prospecter\Core\PersonalData\Application\Identification\Identification;

final class KeptIdentifications implements IdentifyPersonsOutput
{
    /** @var list<Identification> */
    public private(set) array $identifications = [];

    public function present(array $identifications): void
    {
        $this->identifications = $identifications;
    }
}
