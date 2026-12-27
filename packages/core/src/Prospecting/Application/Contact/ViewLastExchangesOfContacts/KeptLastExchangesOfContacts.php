<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewLastExchangesOfContacts;

final class KeptLastExchangesOfContacts implements ViewLastExchangesOfContactsOutput
{
    /**
     * @var array<string, LastExchangeWithContact|null>
     */
    public private(set) array $lastExchanges;

    /**
     * @param array<string, LastExchangeWithContact|null> $lastExchanges by person id, with every person asked about
     */
    public function present(array $lastExchanges): void
    {
        $this->lastExchanges = $lastExchanges;
    }
}
