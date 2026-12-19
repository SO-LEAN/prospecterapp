<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewTagsOfContacts;

final readonly class ViewTagsOfContacts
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
