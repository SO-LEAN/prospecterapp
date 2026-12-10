<?php

declare(strict_types=1);

namespace App\Tags;

use App\Shared\Links;
use App\Tags\Resource\TagsResource;
use Prospecter\Core\Campaigns\Application\Tagging\ConsultOrganizationTags\ConsultOrganizationTags;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * An organization's tags, as the API shows them. A controller calls it after a command, which returns nothing, to
 * answer with the fresh resource.
 */
final readonly class TagsReader
{
    public function __construct(
        #[Target]
        private QueryHandler $consultOrganizationTags,
        private Links $links,
    ) {
    }

    public function read(string $me, string $organizationId): TagsResource
    {
        $presenter = new TagsResourcePresenter($this->links);
        $this->consultOrganizationTags->__invoke(new ConsultOrganizationTags($me, [$organizationId]), $presenter);

        return $presenter->resource;
    }
}
