<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Hydrator;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\FollowUpSheet;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Due;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\Milestone;
use Prospecter\Core\Prospecting\Domain\Model\OpenOpportunity;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * An organization's follow-up as its item keeps it: moments, channels, counts, the prospecting status its exchanges
 * give, and the ids of the opportunities open, won, lost and erased with it. A follow-up kept before its status reads
 * as never contacted until `app:follow-ups:rebuild` recomputes it. A follow-up kept before its last conversation and
 * its open opportunities reads as having none until then, and so does one kept before its missed call.
 */
final class FollowUpDocument
{
    /**
     * @return array<string, mixed>
     */
    public static function of(FollowUp $followUp): array
    {
        $state = Hydrator::stateOf($followUp);
        $due = Typed::objectOrNull($state['nextDue'], Due::class);

        return [
            'accountId' => Typed::object($state['accountId'], AccountId::class)->value,
            'organization' => Typed::object($state['organization'], OrganizationId::class)->value,
            'lastExchange' => self::milestoneDocument(Typed::objectOrNull($state['lastExchange'], Milestone::class)),
            'planned' => array_map(self::milestoneDocument(...), Typed::objects($state['planned'], Milestone::class)),
            'openToDos' => Typed::int($state['openToDos']),
            'nextDue' => null === $due ? null : ['day' => $due->day, 'time' => $due->time],
            'statusByExchanges' => Typed::object($state['byExchanges'], ProspectingStatus::class)->value,
            'wonOpportunities' => array_map(strval(...), Typed::objects($state['wonOpportunities'], OpportunityId::class)),
            'erasedOpportunities' => array_map(strval(...), Typed::objects($state['erasedOpportunities'], OpportunityId::class)),
            'lastConversation' => self::milestoneDocument(Typed::objectOrNull($state['lastConversation'], Milestone::class)),
            'openOpportunities' => array_map(self::openOpportunityDocument(...), Typed::objects($state['openOpportunities'], OpenOpportunity::class)),
            'lostOpportunities' => array_map(strval(...), Typed::objects($state['lostOpportunities'], OpportunityId::class)),
            'missedCall' => self::milestoneDocument(Typed::objectOrNull($state['missedCall'], Milestone::class)),
        ];
    }

    public static function followUp(mixed $document): FollowUp
    {
        $document = Typed::document($document);
        $due = null === $document['nextDue'] ? null : Typed::document($document['nextDue']);

        return Hydrator::restore(FollowUp::class, [
            'accountId' => new AccountId(Typed::string($document['accountId'])),
            'organization' => new OrganizationId(Typed::string($document['organization'])),
            'lastExchange' => null === $document['lastExchange'] ? null : self::milestone($document['lastExchange']),
            'planned' => array_map(self::milestone(...), Typed::documents($document['planned'])),
            'openToDos' => Typed::int($document['openToDos']),
            'nextDue' => null === $due ? null : Hydrator::restore(Due::class, ['day' => Typed::string($due['day']), 'time' => Typed::stringOrNull($due['time'])]),
            'byExchanges' => ProspectingStatus::from(Typed::string($document['statusByExchanges'] ?? ProspectingStatus::NeverContacted->value)),
            'wonOpportunities' => self::opportunities($document['wonOpportunities'] ?? []),
            'erasedOpportunities' => self::opportunities($document['erasedOpportunities'] ?? []),
            'lastConversation' => null === ($document['lastConversation'] ?? null) ? null : self::milestone($document['lastConversation']),
            'openOpportunities' => array_map(self::openOpportunity(...), Typed::documents($document['openOpportunities'] ?? [])),
            'lostOpportunities' => self::opportunities($document['lostOpportunities'] ?? []),
            'missedCall' => null === ($document['missedCall'] ?? null) ? null : self::milestone($document['missedCall']),
        ]);
    }

    /**
     * Reads the facts a sheet shows without restoring the follow-up (ADR 0088).
     */
    public static function sheet(mixed $document): FollowUpSheet
    {
        $document = Typed::document($document);
        $lastExchange = null === $document['lastExchange'] ? null : self::milestone($document['lastExchange']);

        return new FollowUpSheet(
            organizationId: Typed::string($document['organization']),
            lastExchangeAt: $lastExchange?->at,
            lastExchangeChannel: $lastExchange?->channel->value,
            plannedAt: array_map(static fn (array $planned): \DateTimeImmutable => self::milestone($planned)->at, Typed::documents($document['planned'])),
            openToDos: Typed::int($document['openToDos']),
            statusByExchanges: Typed::string($document['statusByExchanges'] ?? ProspectingStatus::NeverContacted->value),
            won: [] !== Typed::strings($document['wonOpportunities'] ?? []),
            lastConversationAt: null === ($document['lastConversation'] ?? null) ? null : self::milestone($document['lastConversation'])->at,
            opportunityOpen: [] !== Typed::documents($document['openOpportunities'] ?? []),
            missedCallAt: null === ($document['missedCall'] ?? null) ? null : self::milestone($document['missedCall'])->at,
        );
    }

    /**
     * @return array{id: string, interlocutor: string|null, revision: int}
     */
    private static function openOpportunityDocument(OpenOpportunity $opportunity): array
    {
        return ['id' => $opportunity->id->value, 'interlocutor' => $opportunity->interlocutor?->value, 'revision' => $opportunity->revision];
    }

    private static function openOpportunity(mixed $document): OpenOpportunity
    {
        $document = Typed::document($document);
        $interlocutor = Typed::stringOrNull($document['interlocutor']);

        return new OpenOpportunity(new OpportunityId(Typed::string($document['id'])), null === $interlocutor ? null : new ContactId($interlocutor), Typed::int($document['revision']));
    }

    /**
     * @return list<OpportunityId>
     */
    private static function opportunities(mixed $ids): array
    {
        return array_map(static fn (string $id): OpportunityId => new OpportunityId($id), Typed::strings($ids));
    }

    /**
     * @return array{at: string, channel: string}|null
     */
    public static function milestoneDocument(?Milestone $milestone): ?array
    {
        return null === $milestone ? null : ['at' => Documents::moment($milestone->at), 'channel' => $milestone->channel->value];
    }

    public static function milestone(mixed $document): Milestone
    {
        $document = Typed::document($document);

        return new Milestone(Documents::momentOf(Typed::string($document['at'])), Channel::from(Typed::string($document['channel'])));
    }
}
