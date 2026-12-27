<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact;

use Prospecter\Core\PersonalData\Application\PersonCard;

final readonly class ContactPage
{
    /**
     * @param list<PersonCard> $contacts
     * @param string|null      $next            the next slice's cursor, null when this slice is the last
     * @param list<string>     $possibleIntents `ContactsIntent` names
     */
    public function __construct(
        public array $contacts,
        public ?string $next,
        public array $possibleIntents,
    ) {
    }
}
