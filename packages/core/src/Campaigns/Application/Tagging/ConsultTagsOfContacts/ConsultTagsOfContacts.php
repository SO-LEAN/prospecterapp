<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ConsultTagsOfContacts;

final readonly class ConsultTagsOfContacts
{
    /**
     * @param list<string> $contactIds a set: a contact list asks for its page
     */
    public function __construct(
        public string $memberId,
        public array $contactIds,
    ) {
    }
}
