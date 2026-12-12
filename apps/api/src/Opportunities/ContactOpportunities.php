<?php

declare(strict_types=1);

namespace App\Opportunities;

use App\Opportunities\Resource\ContactOpportunityLinksResource;
use App\Security\IntentLinks;
use App\Shared\Links;

/**
 * The opportunities' piece of a contact's sheet: the contact's opportunities, and opening one with the contact as its
 * interlocutor, while the reader holds the role their controllers require.
 */
final readonly class ContactOpportunities
{
    private const string ROLE = 'ROLE_PROSPECTOR';

    public function __construct(private Links $links, private IntentLinks $intentLinks)
    {
    }

    public function linksOf(string $contact): ContactOpportunityLinksResource
    {
        if (!$this->intentLinks->holds(self::ROLE)) {
            return new ContactOpportunityLinksResource();
        }

        return new ContactOpportunityLinksResource(
            $this->links->to('api_contacts_opportunities', ['id' => $contact]),
            $this->links->to('api_opportunities_open'),
        );
    }
}
