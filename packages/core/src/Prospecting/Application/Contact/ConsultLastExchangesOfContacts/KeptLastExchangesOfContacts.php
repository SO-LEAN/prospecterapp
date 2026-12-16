<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultLastExchangesOfContacts;

/**
 * Keeps the answer unchanged, for a client that reads it instead of showing it (ADR 0085).
 */
final class KeptLastExchangesOfContacts implements ConsultLastExchangesOfContactsOutput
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
