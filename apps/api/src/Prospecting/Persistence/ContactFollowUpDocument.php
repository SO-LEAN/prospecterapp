<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Hydrator;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Milestone;
use Prospecter\Core\Prospecting\Domain\Model\ProspectingStatus;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * A contact's follow-up as its item keeps it: the moment and the channel of the last exchange held and of the last
 * conversation, and the prospecting status its exchanges give. A follow-up kept before its status reads as never
 * contacted, and one kept before its last conversation reads without one, until `app:follow-ups:rebuild` recomputes
 * it.
 */
final class ContactFollowUpDocument
{
    /**
     * @return array<string, mixed>
     */
    public static function of(ContactFollowUp $followUp): array
    {
        $state = Hydrator::stateOf($followUp);

        return [
            'accountId' => Typed::object($state['accountId'], AccountId::class)->value,
            'contact' => Typed::object($state['contact'], ContactId::class)->value,
            'lastExchange' => FollowUpDocument::milestoneDocument(Typed::objectOrNull($state['lastExchange'], Milestone::class)),
            'status' => Typed::object($state['prospectingStatus'], ProspectingStatus::class)->value,
            'lastConversation' => FollowUpDocument::milestoneDocument(Typed::objectOrNull($state['lastConversation'], Milestone::class)),
        ];
    }

    public static function followUp(mixed $document): ContactFollowUp
    {
        $document = Typed::document($document);

        return Hydrator::restore(ContactFollowUp::class, [
            'accountId' => new AccountId(Typed::string($document['accountId'])),
            'contact' => new ContactId(Typed::string($document['contact'])),
            'lastExchange' => null === $document['lastExchange'] ? null : FollowUpDocument::milestone($document['lastExchange']),
            'prospectingStatus' => ProspectingStatus::from(Typed::string($document['status'] ?? ProspectingStatus::NeverContacted->value)),
            'lastConversation' => null === ($document['lastConversation'] ?? null) ? null : FollowUpDocument::milestone($document['lastConversation']),
        ]);
    }
}
