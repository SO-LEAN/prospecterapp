<?php

declare(strict_types=1);

namespace App\Opportunities;

use App\Contacts\PersonsOfAViewComposition;
use App\Opportunities\Resource\DealPartyResource;
use App\Opportunities\Resource\ListedOpportunityResource;
use App\Opportunities\Resource\OpportunityInterlocutorResource;
use App\Opportunities\Resource\OpportunityListLinksResource;
use App\Opportunities\Resource\OpportunityListResource;
use App\Opportunities\Resource\OpportunityResource;
use App\Opportunities\Resource\StageEntryResource;
use App\PersonalData\Resource\PersonNameResource;
use App\Security\IntentLinks;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunities\ConsultOpportunities;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunities\KeptOpportunities;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunities\OpportunityInList;
use Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunity\ConsultOpportunity;
use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\StageInSheet;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes the opportunities (ADR 0217, 0263). Sales keeps them with their organizations' ids. Prospecting names
 * those organizations (`OrganizationNames`). PersonalData names their interlocutors (`PersonsOfAViewComposition`). A command returns nothing, so a controller
 * reads the opportunity again after it to answer with the fresh resource.
 */
final readonly class OpportunityComposition
{
    private const string DAY = 'Y-m-d';

    public function __construct(
        #[Target]
        private QueryHandler $consultOpportunity,
        #[Target]
        private QueryHandler $consultOpportunities,
        private PersonsOfAViewComposition $personsOfAView,
        private OrganizationNames $organizationNames,
        private Links $links,
        private IntentLinks $intentLinks,
    ) {
    }

    public function read(string $reader, string $id): OpportunityResource
    {
        $presenter = $this->presenter();
        $this->consultOpportunity->__invoke(new ConsultOpportunity(memberId: $reader, opportunityId: $id), $presenter);
        $opportunity = $presenter->opportunity;

        return $this->resourceOf($opportunity, $this->organizationNames->ofOpportunities([$opportunity]), $this->interlocutorsOf($reader, [$opportunity]), $presenter);
    }

    public function ofOrganization(string $reader, string $organizationId): OpportunityListResource
    {
        return $this->list($reader, new ConsultOpportunities($reader, organizationId: $organizationId), $this->links->to('api_organizations_opportunities', ['id' => $organizationId]));
    }

    public function ofContact(string $reader, string $contactId): OpportunityListResource
    {
        return $this->list($reader, new ConsultOpportunities($reader, contactId: $contactId), $this->links->to('api_contacts_opportunities', ['id' => $contactId]));
    }

    private function list(string $reader, ConsultOpportunities $query, LinkResource $self): OpportunityListResource
    {
        $kept = new KeptOpportunities();
        $this->consultOpportunities->__invoke($query, $kept);
        $listed = $kept->opportunities ?? [];
        $opportunities = array_map(static fn (OpportunityInList $shown): OpportunitySheet => $shown->opportunity, $listed);
        $names = $this->organizationNames->ofOpportunities($opportunities);
        $interlocutors = $this->interlocutorsOf($reader, $opportunities);
        $presenter = $this->presenter();

        return new OpportunityListResource(
            array_map(fn (OpportunityInList $shown): ListedOpportunityResource => new ListedOpportunityResource(
                $this->resourceOf($shown->opportunity, $names, $interlocutors, $presenter),
                self::party($shown->viaOrganizationId, $names),
            ), $listed),
            new OpportunityListLinksResource($self, $this->links->to('api_opportunities_open')),
        );
    }

    /**
     * @param list<OpportunitySheet> $opportunities
     *
     * @return array<string, PersonCard> by person id
     */
    private function interlocutorsOf(string $reader, array $opportunities): array
    {
        $interlocutors = array_values(array_filter(array_map(static fn (OpportunitySheet $opportunity): ?string => $opportunity->interlocutorId, $opportunities)));

        return $this->personsOfAView->shownTo($reader, $interlocutors)->contacts;
    }

    /**
     * @param array<string, string>     $names         by organization id
     * @param array<string, PersonCard> $interlocutors by person id
     */
    private function resourceOf(OpportunitySheet $opportunity, array $names, array $interlocutors, OpportunityPresenter $presenter): OpportunityResource
    {
        return new OpportunityResource(
            id: $opportunity->id,
            name: $opportunity->name,
            organization: new DealPartyResource($opportunity->organizationId, $names[$opportunity->organizationId] ?? null),
            endClient: self::party($opportunity->endClientId, $names),
            interlocutor: self::interlocutor($opportunity->interlocutorId, $interlocutors),
            stage: $opportunity->stage,
            dailyRate: $opportunity->dailyRate,
            startsOn: $opportunity->startsOn?->format(self::DAY),
            days: $opportunity->days,
            estimatedAmount: $opportunity->estimatedAmount,
            timeline: array_map(static fn (StageInSheet $entry): StageEntryResource => new StageEntryResource($entry->stage, $entry->enteredAt->format(\DateTimeInterface::ATOM)), $opportunity->stages),
            outcome: $opportunity->outcome,
            lossReason: $opportunity->lossReason,
            lossComment: $opportunity->lossComment,
            closedAt: $opportunity->closedAt?->format(\DateTimeInterface::ATOM),
            openedFrom: $opportunity->openedFromExchangeId,
            createdAt: $opportunity->createdAt->format(\DateTimeInterface::ATOM),
            modifiedAt: $opportunity->modifiedAt->format(\DateTimeInterface::ATOM),
            links: $presenter->linksOf($opportunity),
        );
    }

    /**
     * @param array<string, string> $names by organization id
     */
    private static function party(?string $id, array $names): ?DealPartyResource
    {
        return null === $id ? null : new DealPartyResource($id, $names[$id] ?? null);
    }

    /**
     * @param array<string, PersonCard> $interlocutors by person id
     */
    public static function interlocutor(?string $id, array $interlocutors): ?OpportunityInterlocutorResource
    {
        if (null === $id) {
            return null;
        }
        $card = $interlocutors[$id] ?? null;

        return new OpportunityInterlocutorResource($id, new PersonNameResource($card?->firstName, $card?->lastName));
    }

    private function presenter(): OpportunityPresenter
    {
        return new OpportunityPresenter($this->links, $this->intentLinks);
    }
}
