<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\GetContactsTemperatures;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface GetContactsTemperaturesOutput extends OutputPort
{
    /**
     * @param array<string, string> $temperatures a value of `Temperature` by person id, with every person asked about
     */
    public function present(array $temperatures): void;
}
