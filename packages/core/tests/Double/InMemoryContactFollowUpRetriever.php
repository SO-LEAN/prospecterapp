<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Contact\ContactFollowUps;
use Prospecter\Core\Prospecting\Application\Contact\ContactFollowUpSheet;
use Prospecter\Core\Prospecting\Application\Contact\ViewLastExchangesOfContacts\LastExchangeWithContact;
use Prospecter\Core\Prospecting\Application\Port\ContactFollowUpRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Milestone;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the contacts' follow-ups that the in-memory repository saved, with the facts their items keep.
 */
final readonly class InMemoryContactFollowUpRetriever implements ContactFollowUpRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    /**
     * @param list<ContactId> $contacts
     */
    public function ofContacts(AccountId $accountId, array $contacts): ContactFollowUps
    {
        $followUps = array_filter(array_map(fn (ContactId $contact): ?ContactFollowUp => $this->database->contactFollowUp($accountId, $contact), $contacts));

        return new ContactFollowUps(array_values(array_map(self::sheetOf(...), $followUps)));
    }

    private static function sheetOf(ContactFollowUp $followUp): ContactFollowUpSheet
    {
        $state = StateOf::the($followUp);
        $lastExchange = $state->objectOrNull('lastExchange', Milestone::class);

        return new ContactFollowUpSheet(
            $state->object('contact', ContactId::class)->value,
            $state->object('prospectingStatus', ProspectingStatus::class)->value,
            null === $lastExchange ? null : new LastExchangeWithContact($lastExchange->at, $lastExchange->channel->value),
        );
    }
}
