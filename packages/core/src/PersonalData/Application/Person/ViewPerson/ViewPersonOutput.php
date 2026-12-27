<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Person\ViewPerson;

use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewPersonOutput extends OutputPort
{
    public function present(PersonCard $person): void;
}
