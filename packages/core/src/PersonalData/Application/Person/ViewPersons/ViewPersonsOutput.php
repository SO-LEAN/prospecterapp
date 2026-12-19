<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Person\ViewPersons;

use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewPersonsOutput extends OutputPort
{
    /**
     * @param array<string, PersonCard> $persons keyed by person id
     */
    public function present(array $persons): void;
}
