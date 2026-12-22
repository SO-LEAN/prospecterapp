<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\GetContactsTemperatures;

use Prospecter\Core\Prospecting\Application\Contact\ContactsTemperatures;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface GetContactsTemperaturesOutput extends OutputPort
{
    public function present(ContactsTemperatures $temperatures): void;
}
