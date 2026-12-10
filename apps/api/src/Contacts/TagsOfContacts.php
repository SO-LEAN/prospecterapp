<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\TagsOfContactResource;
use App\Tags\Resource\InheritedTagResource;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultTagsOfContacts\ConsultTagsOfContacts;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultTagsOfContacts\KeptTagsOfContacts;
use Prospecter\Core\Campaigns\Application\Tagging\ContactTagsResponse;
use Prospecter\Core\Campaigns\Application\Tagging\InheritedTagResponse;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the tags contacts carry in Campaigns, in one batch, by kind: their own tags, the inherited ones and the
 * automatic ones (ADR 0141). Campaigns leaves out a person who is not a contact of the reader's account.
 */
final readonly class TagsOfContacts
{
    public function __construct(#[Target] private QueryHandler $consultTagsOfContacts)
    {
    }

    /**
     * @param list<string> $contactIds
     *
     * @return array<string, TagsOfContactResource> by contact id
     */
    public function read(string $reader, array $contactIds): array
    {
        $kept = new KeptTagsOfContacts();
        $this->consultTagsOfContacts->__invoke(new ConsultTagsOfContacts($reader, $contactIds), $kept);

        return array_column(array_map(static fn (ContactTagsResponse $contact): array => [$contact->contactId, self::resourceOf($contact)], $kept->contacts), 1, 0);
    }

    private static function resourceOf(ContactTagsResponse $contact): TagsOfContactResource
    {
        return new TagsOfContactResource(
            $contact->own,
            array_map(static fn (InheritedTagResponse $tag): InheritedTagResource => new InheritedTagResource($tag->name, $tag->from, $tag->geographic), $contact->inherited),
            $contact->automatic,
            $contact->toAttach,
        );
    }
}
