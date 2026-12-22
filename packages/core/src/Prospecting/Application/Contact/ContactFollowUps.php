<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact;

use Prospecter\Core\Prospecting\Application\Contact\ViewLastExchangesOfContacts\LastExchangeWithContact;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;

/**
 * The follow-ups an account keeps for some of its contacts. A contact without one was never contacted, and has no
 * last exchange.
 */
final readonly class ContactFollowUps
{
    /**
     * @param list<ContactFollowUpSheet> $followUps
     */
    public function __construct(public array $followUps)
    {
    }

    /**
     * @param list<string> $contactIds
     *
     * @return array<string, string> a value of `ProspectingStatus` by contact id, with every contact asked about
     */
    #[\NoDiscard]
    public function statusesOf(array $contactIds): array
    {
        $statuses = array_fill_keys($contactIds, ProspectingStatus::NeverContacted->value);
        foreach ($this->followUps as $followUp) {
            $statuses[$followUp->contactId] = $followUp->prospectingStatus;
        }

        return $statuses;
    }

    /**
     * @param list<string> $contactIds
     *
     * @return array<string, LastExchangeWithContact|null> by contact id, with every contact asked about
     */
    #[\NoDiscard]
    public function lastExchangesOf(array $contactIds): array
    {
        $lastExchanges = array_fill_keys($contactIds, null);
        foreach ($this->followUps as $followUp) {
            $lastExchanges[$followUp->contactId] = $followUp->lastExchange;
        }

        return $lastExchanges;
    }
}
