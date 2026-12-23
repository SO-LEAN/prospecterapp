<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Model;

final readonly class NewContact
{
    /**
     * @param list<OrganizationId> $organizations
     */
    public function __construct(
        public PersonId $id,
        public ContactCard $card,
        public array $organizations,
    ) {
    }
}
