<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

/**
 * Reads the contacts that every account exchanged with, without restoring the exchanges (ADR 0088), so that their
 * follow-ups are recomputed (ADR 0103).
 */
interface ContactsWithExchangesRetriever
{
    /**
     * @return iterable<string, string> each contact's id, with the id of the account that exchanged with them, once
     *                                  for each exchange
     */
    public function all(): iterable;
}
