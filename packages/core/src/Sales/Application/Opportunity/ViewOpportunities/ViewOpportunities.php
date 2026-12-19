<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewOpportunities;

/**
 * The opportunities of an organization, or of a contact, open or closed.
 */
final readonly class ViewOpportunities
{
    /**
     * @param string|null $organizationId the organization's, which it deals with or is the end client of
     * @param string|null $contactId      the contact's, which it names as its interlocutor
     */
    public function __construct(
        public string $memberId,
        public ?string $organizationId = null,
        public ?string $contactId = null,
    ) {
    }
}
