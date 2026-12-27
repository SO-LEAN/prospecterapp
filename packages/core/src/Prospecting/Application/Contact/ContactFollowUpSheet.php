<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact;

use Prospecter\Core\Prospecting\Application\Contact\ViewLastExchangesOfContacts\LastExchangeWithContact;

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
