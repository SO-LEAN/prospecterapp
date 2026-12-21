<?php

declare(strict_types=1);

namespace App\Exchanges;

use App\Contacts\PersonsOfAViewComposition;
use App\Contacts\PersonsShown;
use App\Contacts\Resource\InterlocutorResource;
use App\Exchanges\Resource\ExchangeDetailResource;
use App\Exchanges\Resource\StampResource;
use App\Opportunities\OpportunitiesOfAnExchange;
use App\Prospecting\CampaignNames;
use App\Prospecting\Persistence\ExchangeRevisions;
use App\Security\IntentLinks;
use App\Shared\Links;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\ExchangeDetail;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\KeptExchange;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\ViewExchange;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes an exchange's detail (ADR 0217). Prospecting's query reads the exchange, with the organization itself when
 * the exchange has no contact, and its presenter gives its links. Campaigns names the campaign it was logged in. Accounts and PersonalData
 * name its contact and the members who logged, corrected and redacted it, joined by their ids. Sales gives the
 * opportunities of the exchange's organizations. A command returns nothing, so a controller calls this composition
 * after it to answer with the fresh resource. After a move, the controller passes the moment the exchange was moved
 * from, so that the resource offers to move it back there.
 */
final readonly class ExchangeComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $viewExchange,
        private PersonsOfAViewComposition $personsOfAView,
        private Links $links,
        private IntentLinks $intents,
        private ClockInterface $clock,
        private ExchangeRevisions $revisions,
        private OpportunitiesOfAnExchange $opportunities,
        private CampaignNames $campaignNames,
    ) {
    }

    public function read(string $reader, string $id, ?\DateTimeImmutable $movedFrom = null): ExchangeDetailResource
    {
        $kept = new KeptExchange();
        $query = new ViewExchange(prospectorId: $reader, id: $id, asOf: $this->clock->now(), movedFrom: $movedFrom);
        $this->revisions->watch($id);
        $this->viewExchange->__invoke($query, $kept);

        return $this->composed($kept->exchange, $query);
    }

    /**
     * Composes an exchange already read for its voter, without reading it again, at the moment it is composed.
     */
    public function ofKept(string $reader, KeptExchange $exchange): ExchangeDetailResource
    {
        return $this->composed($exchange->exchange, new ViewExchange(prospectorId: $reader, id: $exchange->exchange->id, asOf: $this->clock->now()));
    }

    /**
     * Campaigns names the exchange's campaign. The exchange offers what it offers the query's reader at its moments.
     */
    private function composed(ExchangeDetail $detail, ViewExchange $query): ExchangeDetailResource
    {
        $presenter = new ExchangeDetailPresenter($this->links, $this->intents, $this->campaignNames->of($detail->accountId, null === $detail->campaignId ? [] : [$detail->campaignId]), $query->prospectorId, $query->asOf, $query->movedFrom);
        $presenter->present($detail);

        return $this->resourceOf($query->prospectorId, $presenter);
    }

    private function resourceOf(string $reader, ExchangeDetailPresenter $presenter): ExchangeDetailResource
    {
        $exchange = $presenter->exchange;
        $persons = $this->personsOfAView->shownTo($reader, array_filter([$exchange->personId]), array_values(array_filter([$exchange->createdBy, $exchange->correctedBy, $exchange->redactedBy])));

        return new ExchangeDetailResource(
            id: $exchange->id,
            interlocutor: self::interlocutorOf($exchange, $persons),
            channel: $exchange->channel,
            direction: $exchange->direction,
            occurredAt: $exchange->occurredAt->format(\DateTimeInterface::ATOM),
            status: $exchange->status,
            canceller: $exchange->canceller,
            durationInMinutes: $exchange->durationInMinutes,
            text: $exchange->text,
            place: $exchange->place,
            link: $exchange->link,
            linkAwaited: $exchange->linkAwaited,
            phoneNumber: self::numberToCall($exchange, $persons),
            textFlagged: $exchange->textFlagged,
            textToRedact: $exchange->textToRedact,
            toRedact: $exchange->toRedact,
            organizationIds: $exchange->organizationIds,
            noted: new StampResource($exchange->createdAt->format(\DateTimeInterface::ATOM), $persons->author($exchange->createdBy)),
            corrected: null === $exchange->correctedAt || null === $exchange->correctedBy ? null : new StampResource($exchange->correctedAt->format(\DateTimeInterface::ATOM), $persons->author($exchange->correctedBy)),
            redacted: null === $exchange->redactedAt || null === $exchange->redactedBy ? null : new StampResource($exchange->redactedAt->format(\DateTimeInterface::ATOM), $persons->author($exchange->redactedBy)),
            attachments: $presenter->attachments,
            hiddenAttachments: $exchange->hiddenAttachments,
            campaign: $presenter->campaign,
            bookedByLink: $exchange->bookedByLink,
            importedFrom: $exchange->importedFrom,
            createdByAnAI: $exchange->createdByAnAI,
            revision: $this->revisions->lastRead($exchange->id),
            opportunities: $this->opportunities->of($reader, $exchange->id, $exchange->organizationIds),
            links: $presenter->links,
        );
    }

    /**
     * The organization itself when the exchange has no contact, unnamed once it is no longer known. Its contact
     * otherwise.
     */
    private static function interlocutorOf(ExchangeDetail $exchange, PersonsShown $persons): InterlocutorResource
    {
        if (null === $exchange->personId) {
            return null === $exchange->organizationItself ? InterlocutorResource::ofAnOrganizationNoLongerKnown($exchange->organizationIds[0]) : InterlocutorResource::ofTheOrganization($exchange->organizationItself);
        }

        return InterlocutorResource::ofPerson($exchange->personId, $persons->contact($exchange->personId), $exchange->contactPresence);
    }

    /**
     * The organization's own number, or the contact's number read in clear. A masked number calls nobody.
     */
    private static function numberToCall(ExchangeDetail $exchange, PersonsShown $persons): ?string
    {
        if (null !== $exchange->organizationItself) {
            return $exchange->organizationItself->phoneNumber;
        }

        $contact = $persons->contact($exchange->personId ?? '');

        return null === $contact || $contact->masked ? null : $contact->phoneNumber;
    }
}
