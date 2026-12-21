<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ViewTagsOfContacts;

final readonly class ViewTagsOfContacts
{
    /**
     * @param list<string> $contactIds a set
     */
    public function __construct(
        public string $memberId,
        public array $contactIds,
    ) {
    }
}
