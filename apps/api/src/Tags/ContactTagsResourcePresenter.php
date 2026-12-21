<?php

declare(strict_types=1);

namespace App\Tags;

use App\Shared\Links;
use App\Tags\Resource\ContactTagsResource;
use App\Tags\Resource\InheritedTagResource;
use App\Tags\Resource\TagLinksResource;
use App\Tags\Resource\TagResource;
use App\Tags\Resource\TagsLinksResource;
use Prospecter\Core\Campaigns\Application\Port\ContactTagSources;
use Prospecter\Core\Campaigns\Application\Tagging\ViewContactTags\ViewContactTagsOutput;

/**
 * Presents one contact's tags as the API shows them. The presenter is an object of the call (ADR 0085). Only the
 * contact's own tags can be taken off, each by its name without its `#`.
 */
final class ContactTagsResourcePresenter implements ViewContactTagsOutput
{
    private const string MARK = '#';

    public private(set) ContactTagsResource $resource;

    public function __construct(private readonly Links $links, private readonly string $contactId)
    {
    }

    public function present(ContactTagSources $contact): void
    {
        $id = ['id' => $this->contactId];

        $this->resource = new ContactTagsResource(
            array_map(fn (string $name): TagResource => new TagResource($name, new TagLinksResource($this->links->to('api_contacts_take_off_tag', [...$id, 'tag' => ltrim($name, self::MARK)]))), $contact->ownTags()),
            array_map(InheritedTagResource::of(...), $contact->inheritedTags()),
            $contact->automaticTags(),
            new TagsLinksResource($this->links->to('api_contacts_tags', $id), $this->links->to('api_contacts_tag', $id)),
        );
    }
}
