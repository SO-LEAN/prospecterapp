<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Facts;

use Prospecter\Core\Prospecting\Application\Contact\ContactFollowUps;
use Prospecter\Core\Prospecting\Application\FollowUpSheet;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;

/**
 * The follow-ups an account keeps for some of its organizations and contacts. An organization's status asks the rule
 * its follow-up asks. An organization or a contact without a follow-up was never contacted.
 */
final readonly class ProspectingStatuses
{
    /**
     * @param list<FollowUpSheet> $organizations
     */
    public function __construct(public array $organizations, public ContactFollowUps $contacts)
    {
    }

    /**
     * @param list<string> $organizationIds
     *
     * @return array<string, string> a value of `ProspectingStatus` by organization id, with every organization asked
     *                               about
     */
    #[\NoDiscard]
    public function ofOrganizations(array $organizationIds): array
    {
        $statuses = array_fill_keys($organizationIds, ProspectingStatus::NeverContacted->value);
        foreach ($this->organizations as $followUp) {
            $statuses[$followUp->organizationId] = $followUp->prospectingStatus();
        }

        return $statuses;
    }

    /**
     * @param list<string> $contactIds
     *
     * @return array<string, string> a value of `ProspectingStatus` by contact id, with every contact asked about
     */
    #[\NoDiscard]
    public function ofContacts(array $contactIds): array
    {
        return $this->contacts->statusesOf($contactIds);
    }
}
