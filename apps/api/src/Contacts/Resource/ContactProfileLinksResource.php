<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;

final readonly class ContactProfileLinksResource
{
    public function __construct(
        #[Offers('api_contacts_rename')]
        public ?LinkResource $rename = null,
        #[Offers('api_contacts_change_job_title')]
        public ?LinkResource $changeJobTitle = null,
        #[Offers('api_contacts_change_title')]
        public ?LinkResource $changeTitle = null,
        #[Offers('api_contacts_change_contact_details')]
        public ?LinkResource $changeContactDetails = null,
        #[Offers('api_contacts_change_picture')]
        public ?LinkResource $changePicture = null,
        #[Offers('api_contacts_forget')]
        public ?LinkResource $forget = null,
    ) {
    }
}
