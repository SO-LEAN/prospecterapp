<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

/**
 * Reads the contacts that every account knows, through its organizations or as contacts to attach, without restoring
 * them (ADR 0088), so that where they stand in the contacts' list is recomputed (ADR 0103).
 */
interface KnownContactsRetriever
{
    /**
     * @return iterable<string, string> each contact's id, with the id of the account that knows them, once for each
     *                                  organization that names them
     */
    public function all(): iterable;
}
