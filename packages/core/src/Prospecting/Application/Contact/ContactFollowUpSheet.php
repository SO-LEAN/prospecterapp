<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact;

use Prospecter\Core\Prospecting\Application\Contact\ViewLastExchangesOfContacts\LastExchangeWithContact;

/**
 * Where the account stands with one of its contacts, as the contact's follow-up keeps it: its status, and its last
 * exchange held, if any.
 */
final readonly class ContactFollowUpSheet
{
    /**
     * @param string $prospectingStatus a value of `ProspectingStatus`
     */
    public function __construct(
        public string $contactId,
        public string $prospectingStatus,
        public ?LastExchangeWithContact $lastExchange,
    ) {
    }
}
