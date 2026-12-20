<?php

declare(strict_types=1);

namespace App\Tags;

use App\Tags\Resource\SuggestedTagsResource;
use App\Tags\Resource\TagFamilyResource;
use Prospecter\Core\Campaigns\Application\Tagging\SuggestedTags;
use Prospecter\Core\Campaigns\Application\Tagging\ViewSuggestedTags\ViewSuggestedTagsOutput;

/** Presents the tags proposed to an account. The presenter is an object of the call (ADR 0085). */
final class SuggestedTagsPresenter implements ViewSuggestedTagsOutput
{
    public private(set) SuggestedTagsResource $resource;

    public function present(SuggestedTags $suggested): void
    {
        $families = [];

        foreach ($suggested->predefined() as $family => $tags) {
            $families[] = new TagFamilyResource($family, $tags);
        }

        $this->resource = new SuggestedTagsResource($families, $suggested->own(), $suggested->automatic(), $suggested->geographic(), $suggested->ofOrganizations());
    }
}
