<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Contact\ContactsTemperatures;
use Prospecter\Core\Prospecting\Application\Port\ContactsTemperaturesRetriever;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\Milestone;
use Prospecter\Core\Prospecting\Domain\Model\OpenOpportunity;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The DynamoDB retriever in the scenarios. It reads the follow-ups the repositories saved, without their getters.
 */
final readonly class InMemoryContactsTemperaturesRetriever implements ContactsTemperaturesRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function of(AccountId $accountId, array $contacts): ContactsTemperatures
    {
        $lastConversations = [];
        foreach ($contacts as $contact) {
            $followUp = $this->database->contactFollowUp($accountId, $contact);
            $lastConversations[$contact->value] = null === $followUp ? null : StateOf::the($followUp)->objectOrNull('lastConversation', Milestone::class)?->at;
        }

        return new ContactsTemperatures($lastConversations, $this->interlocutorsOfOpenOpportunities($accountId));
    }

    /**
     * @return list<string>
     */
    private function interlocutorsOfOpenOpportunities(AccountId $accountId): array
    {
        $openOpportunities = array_merge([], ...array_map(static fn (FollowUp $followUp): array => StateOf::the($followUp)->listOf('openOpportunities', OpenOpportunity::class), $this->database->followUpsOf($accountId)));

        return array_values(array_filter(array_map(static fn (OpenOpportunity $open): ?string => $open->interlocutor?->value, $openOpportunities)));
    }
}
