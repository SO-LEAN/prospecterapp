<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\ContactInListResource;
use App\Contacts\Resource\TaggedContactListResource;
use App\Shared\Links;
use Prospecter\Core\Campaigns\Application\Tagging\SearchContactsByTags\SearchContactsByTags;
use Prospecter\Core\Campaigns\Application\Tagging\SearchContactsByTags\TaggedContactPage;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class TaggedContactsComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $searchContactsByTags,
        private ContactsInList $contactsInList,
        private Links $links,
    ) {
    }

    /**
     * A contact just erased keeps their tags until Campaigns reacts to the erasure: their missing card leaves them out.
     * A page never comes back empty while a next one follows (ADR 0217).
     *
     * @param list<string> $chosen the tags' names, without their mark
     * @param string       $tags   the chosen tags, as the query names them
     */
    public function search(string $memberId, array $chosen, string $tags, ?string $after): TaggedContactListResource
    {
        do {
            $presenter = new TaggedContactPagePresenter($this->links, $tags);
            $this->searchContactsByTags->__invoke(new SearchContactsByTags($memberId, $chosen, $after), $presenter);
            $page = $presenter->page;
            $shown = $this->contactsShown($memberId, $page);
            $after = $page->next;
        } while ([] === $shown && null !== $after);

        return new TaggedContactListResource($shown, $page->found, $presenter->links);
    }

    /**
     * @return list<ContactInListResource> in the page's order
     */
    private function contactsShown(string $memberId, TaggedContactPage $page): array
    {
        $contacts = $this->contactsInList->of($memberId, $page->contactIds);

        return array_values(array_filter(array_map(static fn (string $id): ?ContactInListResource => $contacts[$id] ?? null, $page->contactIds)));
    }
}
