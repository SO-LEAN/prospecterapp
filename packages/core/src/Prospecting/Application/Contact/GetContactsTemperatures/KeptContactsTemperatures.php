<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\GetContactsTemperatures;

use Prospecter\Core\Prospecting\Application\Contact\ContactsTemperatures;

final class KeptContactsTemperatures implements GetContactsTemperaturesOutput
{
    public private(set) ContactsTemperatures $temperatures;

    public function present(ContactsTemperatures $temperatures): void
    {
        $this->temperatures = $temperatures;
    }
}
