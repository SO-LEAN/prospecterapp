<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultLastExchangesOfContacts;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultLastExchangesOfContactsOutput extends OutputPort
{
    /**
     * @param array<string, LastExchangeWithContact|null> $lastExchanges by person id, with every person asked about
     */
    public function present(array $lastExchanges): void;
}
