<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewOrganizationsOfContacts;

final readonly class ViewOrganizationsOfContacts
{
    /**
     * @param list<string> $personIds
     */
    public function __construct(
        public string $prospectorId,
        public array $personIds,
    ) {
    }
}
