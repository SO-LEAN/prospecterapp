<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

final readonly class ContactCorrespondent extends Correspondent
{
    /**
     * @param list<OrganizationId> $organizationsOfTheContact
     */
    public function __construct(ContactId $contact, array $organizationsOfTheContact)
    {
        parent::__construct($contact, $contact, $organizationsOfTheContact);
    }
}
