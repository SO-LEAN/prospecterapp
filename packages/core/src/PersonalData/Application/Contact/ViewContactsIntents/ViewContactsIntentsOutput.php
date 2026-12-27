<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\ViewContactsIntents;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewContactsIntentsOutput extends OutputPort
{
    /**
     * @param list<string> $possibleIntents `ContactsIntent` names
     */
    public function present(array $possibleIntents): void;
}
