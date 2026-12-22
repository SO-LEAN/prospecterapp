<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Contact\ContactsTemperatures;
use Prospecter\Core\Prospecting\Application\Port\ContactsTemperaturesRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the contacts' follow-ups in `CONTACT_FOLLOW_UPS#<account>` by `BatchGetItem`, and the open opportunities of
 * the account's follow-ups in `FOLLOW_UPS#<account>` in one query. It restores neither (ADR 0088).
 */
final readonly class DynamoContactsTemperaturesRetriever implements ContactsTemperaturesRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function of(AccountId $accountId, array $contacts): ContactsTemperatures
    {
        return new ContactsTemperatures($this->lastConversationsOf($accountId, $contacts), $this->interlocutorsOfOpenOpportunities($accountId));
    }

    /**
     * @param list<ContactId> $contacts
     *
     * @return array<string, \DateTimeImmutable|null>
     */
    private function lastConversationsOf(AccountId $accountId, array $contacts): array
    {
        $partition = FollowUpKeys::ofContactsOf($accountId->value);
        $lastConversations = array_fill_keys(array_map(static fn (ContactId $contact): string => $contact->value, $contacts), null);

        foreach ($this->prospectingTable->items(array_map(static fn (ContactId $contact): array => [$partition, FollowUpKeys::contact($contact->value)], $contacts)) as $item) {
            $document = Typed::document($item['followUp']);
            $lastConversation = $document['lastConversation'] ?? null;
            $lastConversations[Typed::string($document['contact'])] = null === $lastConversation ? null : FollowUpDocument::milestone($lastConversation)->at;
        }

        return $lastConversations;
    }

    /**
     * @return list<string>
     */
    private function interlocutorsOfOpenOpportunities(AccountId $accountId): array
    {
        $followUps = Typed::documents(array_column($this->prospectingTable->query(FollowUpKeys::ofAccount($accountId->value)), 'followUp'));
        $openOpportunities = array_merge([], ...array_map(static fn (array $followUp): array => Typed::documents($followUp['openOpportunities'] ?? []), $followUps));

        return array_values(array_filter(array_map(static fn (array $opportunity): ?string => Typed::stringOrNull($opportunity['interlocutor']), $openOpportunities)));
    }
}
