<?php

declare(strict_types=1);

namespace App\Opportunities;

use App\Opportunities\Resource\ContactOpportunityLinksResource;
use App\Shared\Links;

/**
 * The opportunities' piece of a contact's sheet: the contact's opportunities, and opening one with the contact as its
 * interlocutor. Only a prospector reads a contact, and a prospector reaches the opportunities, so the piece offers both
 * links.
 */
final readonly class ContactOpportunities
{
    public function __construct(private Links $links)
    {
    }

    public function linksOf(string $contact): ContactOpportunityLinksResource
    {
        return new ContactOpportunityLinksResource(
            $this->links->to('api_contacts_opportunities', ['id' => $contact]),
            $this->links->to('api_opportunities_open'),
        );
    }
}
