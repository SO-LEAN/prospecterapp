<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\CallerResource;
use App\Prospecting\OrganizationReader;
use App\Prospecting\Resource\OrganizationResource;
use Prospecter\Core\PersonalData\Application\Identification\RecognizeCallingContact\KeptCallingContacts;
use Prospecter\Core\PersonalData\Application\Identification\RecognizeCallingContact\RecognizeCallingContact;
use Prospecter\Core\Prospecting\Application\Identification\RecognizeCallingOrganization\KeptCallingOrganizations;
use Prospecter\Core\Prospecting\Application\Identification\RecognizeCallingOrganization\RecognizeCallingOrganization;
use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Each organization is read again by its id, so that it shows its revision (ADR 0187).
 */
final readonly class CallerComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $recognizeCallingOrganization,
        #[Target]
        private QueryHandler $recognizeCallingContact,
        private OrganizationReader $organizationReader,
        private ContactsInList $contactsInList,
    ) {
    }

    public function recognize(string $memberId, string $phoneNumber): CallerResource
    {
        $organizations = new KeptCallingOrganizations();
        $this->recognizeCallingOrganization->__invoke(new RecognizeCallingOrganization($memberId, $phoneNumber), $organizations);
        $contacts = new KeptCallingContacts();
        $this->recognizeCallingContact->__invoke(new RecognizeCallingContact($memberId, $phoneNumber), $contacts);

        return new CallerResource(
            array_map(fn (OrganizationSheet $organization): OrganizationResource => $this->organizationReader->read($organization->id), $organizations->organizations),
            array_values($this->contactsInList->ofCards($memberId, $contacts->contacts)),
        );
    }
}
