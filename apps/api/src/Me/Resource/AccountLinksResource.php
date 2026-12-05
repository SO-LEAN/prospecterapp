<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;
use App\Shared\Resource\TemplatedLinkResource;
use OpenApi\Attributes as OA;

/**
 * One link per intent that the signed-in user may carry out on their account now, one per creation their roles allow
 * (ADR 0250), one per section their roles let them reach, and the template of each record they may read (ADR 0251).
 * A link is absent when they may not.
 */
final readonly class AccountLinksResource
{
    public function __construct(
        public LinkResource $self,
        #[OA\Property(nullable: false)]
        #[Offers('api_me_change_name')]
        public ?LinkResource $changeMyName = null,
        #[OA\Property(nullable: false)]
        #[Offers('api_me_change_contact_details')]
        public ?LinkResource $changeMyContactDetails = null,
        #[OA\Property(nullable: false)]
        #[Offers('api_me_change_picture')]
        public ?LinkResource $changeMyPicture = null,
        #[OA\Property(nullable: false)]
        #[Offers('api_me_revise_organization_identity')]
        public ?LinkResource $reviseMyOrganizationIdentity = null,
        #[OA\Property(nullable: false)]
        #[Offers('api_me_change_organization_logo')]
        public ?LinkResource $changeMyOrganizationLogo = null,
        #[OA\Property(nullable: false)]
        #[Offers('api_me_relocate_organization')]
        public ?LinkResource $relocateMyOrganization = null,
        #[OA\Property(description: 'My dashboard. Offered only to a prospector', nullable: false)]
        public ?LinkResource $dashboard = null,
        #[OA\Property(description: 'The organizations my team prospects. Offered only to a prospector', nullable: false)]
        public ?LinkResource $organizations = null,
        #[OA\Property(description: 'My team\'s contacts. Offered only to a prospector', nullable: false)]
        public ?LinkResource $contacts = null,
        #[OA\Property(description: 'My calendar over a period: the client fills the template\'s query. Offered only to a prospector', nullable: false)]
        public ?TemplatedLinkResource $calendar = null,
        #[OA\Property(description: 'My team\'s campaigns. Offered only to a prospector with the right to manage personal data', nullable: false)]
        public ?LinkResource $campaigns = null,
        #[OA\Property(description: 'My to-dos. Offered only to a prospector with the right to manage personal data', nullable: false)]
        public ?LinkResource $toDos = null,
        #[OA\Property(description: 'An organization, read by its id: the client fills the template. Offered only to a prospector', nullable: false)]
        public ?TemplatedLinkResource $organization = null,
        #[OA\Property(description: 'A contact, read by its id: the client fills the template. Offered only to a prospector', nullable: false)]
        public ?TemplatedLinkResource $contact = null,
        #[OA\Property(description: 'A campaign, read by its id on the reader\'s clock: the client fills the template with the campaign\'s id and the reader\'s time zone. Offered only to a prospector with the right to manage personal data', nullable: false)]
        public ?TemplatedLinkResource $campaign = null,
        #[OA\Property(description: 'Start prospecting an organization. Offered only to a prospector', nullable: false)]
        #[Offers('api_organizations_start_prospecting')]
        public ?LinkResource $startProspecting = null,
        #[OA\Property(description: 'Collect a contact for the organizations the body names. Offered only to a prospector with the right to manage personal data', nullable: false)]
        #[Offers('api_contacts_collect')]
        public ?LinkResource $collect = null,
        #[OA\Property(description: 'Prepare a team campaign. Offered only to a prospector with the right to manage personal data', nullable: false)]
        #[Offers('api_campaigns_prepare')]
        public ?LinkResource $prepare = null,
    ) {
    }
}
