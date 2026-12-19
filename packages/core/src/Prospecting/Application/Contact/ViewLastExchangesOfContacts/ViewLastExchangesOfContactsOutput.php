<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewLastExchangesOfContacts;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewLastExchangesOfContactsOutput extends OutputPort
{
    /**
     * @param array<string, LastExchangeWithContact|null> $lastExchanges by person id, with every person asked about
     */
    public function present(array $lastExchanges): void;
}
