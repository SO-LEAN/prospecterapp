<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

interface ContactsWithExchangesRetriever
{
    /**
     * @return iterable<string, string> the account's id by contact id, once per exchange
     */
    public function all(): iterable;
}
