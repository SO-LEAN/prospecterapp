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
use Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy\KeptContactsFound;
use Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy\WhichContactsAreFoundBy;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\SearchProspectedOrganizations;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes a slice of the organizations a member's account prospects (ADR 0217). A search finds them by the beginning
 * of their corporate name, email or city, or of their contacts' names. They come in the order asked for. For a text,
 * PersonalData first gives the persons it finds by name, as the member reads them. Prospecting then finds and sums up
 * the organizations, by their own keys and among those that name these persons. Campaigns gives the tags each one
 * carries. PersonalData names the contacts the search found. The parts are joined by the organizations' and the
 * persons' ids. The endpoint and the MCP tool answer with it.
 */
final readonly class OrganizationSearchComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $searchProspectedOrganizations,
        #[Target]
        private QueryHandler $whichContactsAreFoundBy,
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
            personIds: $this->foundBy($memberId, $query->q),
        ), $presenter);

        return new OrganizationListResource($this->organizationsInList->of($memberId, $presenter->resource->items, $this->named($memberId, $presenter->contactsFound)), $presenter->resource->links);
    }

    /**
     * @return list<string>
     */
    private function foundBy(string $memberId, string $text): array
    {
        if ('' === $text) {
            return [];
        }

        $found = new KeptContactsFound();
        $this->whichContactsAreFoundBy->__invoke(new WhichContactsAreFoundBy($memberId, $text), $found);

        return $found->contactIds;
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
