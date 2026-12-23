<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda;

use Prospecter\Core\Prospecting\Application\Contact\ViewOrganizationsOfContacts\OrganizationOfContact;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\OrganizationSheet;

final readonly class Interlocutors
{
    /**
     * @param array<string, OrganizationSheet>           $organizationsMetAlone   by id
     * @param array<string, list<OrganizationOfContact>> $organizationsOfContacts by person id
     */
    public function __construct(
        public array $organizationsMetAlone = [],
        public array $organizationsOfContacts = [],
    ) {
    }

    /**
     * @param list<ExchangeInTimeline> $exchanges
     *
     * @return list<ExchangeInTimeline>
     */
    public function known(array $exchanges): array
    {
        return array_values(array_filter($exchanges, fn (ExchangeInTimeline $exchange): bool => null !== $exchange->personId || isset($this->organizationsMetAlone[$exchange->organizationIds[0]])));
    }
}
