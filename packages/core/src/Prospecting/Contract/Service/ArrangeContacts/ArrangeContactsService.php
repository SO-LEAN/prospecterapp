<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ArrangeContacts;

/**
 * A service Prospecting offers the API's compositions (ADR 0217): a slice of the account's contacts, ordered and kept
 * on Prospecting's own facts. It refuses a member who is no prospector (UnknownProspector).
 */
interface ArrangeContactsService
{
    public function __invoke(ArrangeContacts $query, ArrangeContactsOutput $output): void;
}
