<?php

declare(strict_types=1);

namespace App\Tags;

use App\Shared\Links;
use App\Tags\Resource\ContactTagsResource;
use Prospecter\Core\Campaigns\Application\Tagging\ViewContactTags\ViewContactTags;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class ContactTagsReader
{
    public function __construct(
        #[Target]
        private QueryHandler $viewContactTags,
        private Links $links,
    ) {
    }

    public function read(string $me, string $contactId): ContactTagsResource
    {
        $presenter = new ContactTagsResourcePresenter($this->links, $contactId);
        $this->viewContactTags->__invoke(new ViewContactTags($me, $contactId), $presenter);

        return $presenter->resource;
    }
}
