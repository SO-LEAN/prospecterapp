<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Facts;

use Prospecter\Core\Prospecting\Application\Contact\ContactFollowUps;
use Prospecter\Core\Prospecting\Application\FollowUpSheet;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;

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
     * @return array<string, string> a `ProspectingStatus` value by organization id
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
     * @return array<string, string> a `ProspectingStatus` value by contact id
     */
    #[\NoDiscard]
    public function ofContacts(array $contactIds): array
    {
        return $this->contacts->statusesOf($contactIds);
    }
}
