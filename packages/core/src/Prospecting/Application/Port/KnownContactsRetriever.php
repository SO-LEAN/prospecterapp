<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

interface KnownContactsRetriever
{
    /**
     * @return iterable<string, string> the account's id by contact id, once per organization that names them
     */
    public function all(): iterable;
}
