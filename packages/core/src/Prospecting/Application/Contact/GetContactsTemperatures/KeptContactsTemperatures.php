<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\GetContactsTemperatures;

use Prospecter\Core\Prospecting\Application\Contact\ContactsTemperatures;

/**
 * Keeps the answer unchanged, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptContactsTemperatures implements GetContactsTemperaturesOutput
{
    public private(set) ContactsTemperatures $temperatures;

    public function present(ContactsTemperatures $temperatures): void
    {
        $this->temperatures = $temperatures;
    }
}
