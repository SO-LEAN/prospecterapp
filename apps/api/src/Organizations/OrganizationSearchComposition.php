<?php

declare(strict_types=1);

namespace App\Organizations;

use App\Contacts\PersonsOfAViewComposition;
use App\Organizations\Resource\FoundContactResource;
use App\Organizations\Resource\OrganizationListResource;
use App\Prospecting\Input\OrganizationListQuery;
use App\Prospecting\Presenter\OrganizationPagePresenter;
use App\Security\IntentLinks;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\SearchProspectedOrganizations;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes a slice of the organizations a member's account prospects (ADR 0217). A search finds them by the beginning
 * of their corporate name, email or city, or of their contacts' names. They come in the order asked for. Prospecting
 * finds and sums them up. Campaigns gives the tags each one carries. PersonalData names the contacts the search found,
 * as the member reads them. The parts are joined by the organizations' and the persons' ids. The endpoint and the MCP
 * tool answer with it.
 */
final readonly class OrganizationSearchComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $searchProspectedOrganizations,
        private OrganizationsInList $organizationsInList,
        private ImageResourceFactory $imageResourceFactory,
        private Links $links,
        private IntentLinks $intentLinks,
        private ClockInterface $clock,
        private PersonsOfAViewComposition $personsOfAView,
    ) {
    }

    public function search(string $memberId, OrganizationListQuery $query): OrganizationListResource
    {
        $presenter = OrganizationPagePresenter::offeringTheirCommands($this->imageResourceFactory, $this->links, $this->intentLinks, $query);
        $this->searchProspectedOrganizations->__invoke(new SearchProspectedOrganizations(
            prospectorId: $memberId,
            asOf: $this->clock->now(),
            query: $query->q,
            after: $query->after,
            order: $query->order,
            withoutNextStep: $query->withoutNextStep,
            statuses: $query->statuses(),
            temperatures: $query->temperatures(),
        ), $presenter);

        return new OrganizationListResource($this->organizationsInList->of($memberId, $presenter->resource->items, $this->named($memberId, $presenter->contactsFound)), $presenter->resource->links);
    }

    /**
     * A contact PersonalData no longer reads is left out.
     *
     * @param array<string, list<string>> $contactsFound
     *
     * @return array<string, list<FoundContactResource>>
     */
    private function named(string $memberId, array $contactsFound): array
    {
        $persons = $this->personsOfAView->shownTo($memberId, array_merge(...array_values($contactsFound)));

        return array_map(static fn (array $contacts): array => array_values(array_filter(array_map(static fn (string $id): ?FoundContactResource => self::foundContact($id, $persons->contact($id)), $contacts))), $contactsFound);
    }

    private static function foundContact(string $id, ?PersonCard $card): ?FoundContactResource
    {
        return null === $card ? null : new FoundContactResource($id, $card->firstName, $card->lastName);
    }
}
