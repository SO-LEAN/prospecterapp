<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultTemperaturesOfContacts;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultTemperaturesOfContactsOutput extends OutputPort
{
    /**
     * @param array<string, string> $temperatures a value of `Temperature` by person id, with every person asked about
     */
    public function present(array $temperatures): void;
}
